<?php

namespace Ganadev\FileManager\Services;

use Ganadev\FileManager\Contracts\MediaUsageResolver;
use Ganadev\FileManager\Models\FileManagerFile;
use Ganadev\FileManager\Support\FileName;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use ZipArchive;

class MediaCommandService
{
    private const IMAGE_MIMES = [
        'image/jpeg',
        'image/pjpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'image/bmp',
    ];

    public function __construct(
        private ImageProcessor $imageProcessor,
        private MediaUsageResolver $references,
        private TrashService $trash,
        private FileAuditService $audit,
        private MediaStorageService $storage,
        private MediaDiskService $disks,
    ) {}

    public function upload(UploadedFile $file, string $folder, ?Authenticatable $user): FileManagerFile
    {
        $folder = $this->storage->normalizeFolder($folder);

        $mime = (string) $file->getMimeType();
        $maxKb = (int) config('file-manager.max_upload_kb', 51200);

        if ($file->getSize() > $maxKb * 1024) {
            throw new RuntimeException('Ukuran file melebihi batas '.$maxKb.' KB.');
        }

        $base = FileName::base($file->getClientOriginalName());
        $isImage = in_array($mime, self::IMAGE_MIMES, true);

        if (! $isImage) {
            $extension = strtolower((string) $file->getClientOriginalExtension());
            $allowed = config('file-manager.allowed_extensions', []);

            if ($extension === '' || ! in_array($extension, $allowed, true)) {
                throw new RuntimeException('Tipe file tidak didukung: '.$extension);
            }

            [$name, $replace] = $this->uploadTarget($folder, $base, $extension);
            $path = $folder.'/'.$name;
            $existing = $replace ? FileManagerFile::query()->where('path', $path)->first() : null;
            $contents = (string) file_get_contents($file->getRealPath());

            if ($replace) {
                $this->deleteThumb($path);
            }

            Storage::disk('public')->put($path, $contents);

            $media = $existing ?? new FileManagerFile;
            $this->clearTrashedState($media);
            $media->fill([
                'path' => $path,
                'name' => $name,
                'folder' => $folder,
                'extension' => $extension,
                'mime_type' => $mime ?: null,
                'size' => Storage::disk('public')->size($path),
                'visibility' => 'public',
                'disk' => 'public',
                'uploaded_by' => $user?->id,
            ])->save();

            $this->audit->log('upload', $path, 'success', $replace ? 'Menimpa file yang sudah ada.' : null, $user);

            return $media;
        }

        $isGif = $mime === 'image/gif';
        $extension = $isGif ? 'gif' : 'webp';
        [$name, $replace] = $this->uploadTarget($folder, $base, $extension);
        $path = $folder.'/'.$name;
        $existing = $replace ? FileManagerFile::query()->where('path', $path)->first() : null;

        $contents = (string) file_get_contents($file->getRealPath());

        if (! $isGif) {
            $contents = (string) $this->imageProcessor->optimize(
                $contents,
                $mime,
                config('file-manager')
            );

            if (! str_starts_with($contents, 'RIFF') || substr($contents, 8, 4) !== 'WEBP') {
                throw new RuntimeException('Gagal mengonversi gambar ke WebP.');
            }
        }

        if ($replace) {
            $this->deleteThumb($path);
        }

        Storage::disk('public')->put($path, $contents);

        $size = getimagesizefromstring($contents) ?: null;

        $media = $existing ?? new FileManagerFile;
        $this->clearTrashedState($media);
        $media->fill([
            'path' => $path,
            'name' => $name,
            'folder' => $folder,
            'extension' => $extension,
            'mime_type' => $isGif ? 'image/gif' : 'image/webp',
            'size' => Storage::disk('public')->size($path),
            'width' => $size[0] ?? null,
            'height' => $size[1] ?? null,
            'visibility' => $this->visibilityFor($extension),
            'disk' => 'public',
            'uploaded_by' => $user?->id,
        ])->save();

        $this->audit->log('upload', $path, 'success', $replace ? 'Menimpa file yang sudah ada.' : null, $user);

        return $media;
    }

    public function updateVisibility(string $path, string $visibility, ?Authenticatable $user): FileManagerFile
    {
        $path = $this->storage->normalizePath($path);

        if (! in_array($visibility, ['public', 'private'], true)) {
            throw new RuntimeException('Visibilitas tidak valid.');
        }

        $file = FileManagerFile::query()->firstOrNew(['path' => $path]);
        $oldVisibility = $file->exists ? $file->visibility : 'public';
        $oldDiskName = $this->disks->diskName($oldVisibility);

        if (! Storage::disk($oldDiskName)->exists($path) && Storage::disk('public')->exists($path)) {
            $oldDiskName = 'public';
        }

        $targetDiskName = $this->disks->diskName($visibility);
        $source = Storage::disk($oldDiskName);
        $target = Storage::disk($targetDiskName);

        if (! $source->exists($path)) {
            throw new RuntimeException('File tidak ditemukan.');
        }

        if ($visibility === 'private' && $this->references->isUsed($path)) {
            throw new RuntimeException('File masih dipakai konten dan tidak bisa dijadikan private.');
        }

        if ($file->exists && $file->visibility === $visibility) {
            return $file;
        }

        if ($oldDiskName !== $targetDiskName) {
            if ($target->exists($path)) {
                throw new RuntimeException('File dengan path yang sama sudah ada di storage tujuan.');
            }

            $target->makeDirectory(dirname($path));
            $stream = $source->readStream($path);

            if (! is_resource($stream)) {
                throw new RuntimeException('Gagal membaca file untuk dipindahkan.');
            }

            $written = $target->writeStream($path, $stream);
            fclose($stream);

            if (! $written) {
                throw new RuntimeException('Gagal menulis file ke storage tujuan.');
            }

            $thumbPath = dirname($path).'/'.config('file-manager.thumb_folder', 'thumbs').'/'.basename($path);

            if ($source->exists($thumbPath)) {
                $target->makeDirectory(dirname($thumbPath));
                $thumbStream = $source->readStream($thumbPath);

                if (is_resource($thumbStream)) {
                    $target->writeStream($thumbPath, $thumbStream);
                    fclose($thumbStream);
                }

                $source->delete($thumbPath);
            }

            $source->delete($path);
        }

        $disk = Storage::disk($targetDiskName);

        $file->fill([
            'name' => basename($path),
            'folder' => dirname($path),
            'extension' => strtolower(pathinfo($path, PATHINFO_EXTENSION)),
            'mime_type' => $disk->mimeType($path) ?: null,
            'size' => $disk->size($path),
            'visibility' => $visibility,
            'disk' => $targetDiskName,
        ]);

        if (! $file->exists && $file->uploaded_by === null) {
            $file->uploaded_by = $user?->id;
        }

        $file->save();

        $this->audit->log('visibility', $path, 'success', 'Menjadi '.$visibility, $user);

        return $file;
    }

    /**
     * @return array{content: string, size: int, modified: int}
     */
    public function readContent(string $path): array
    {
        $path = $this->storage->normalizePath($path);
        $this->assertEditable($path);

        $diskName = $this->disks->diskNameForPath($path);
        $disk = Storage::disk($diskName);

        if (! $disk->exists($path)) {
            throw new RuntimeException('File tidak ditemukan.');
        }

        $maxBytes = (int) config('file-manager.editable_max_kb', 2048) * 1024;

        if ($disk->size($path) > $maxBytes) {
            throw new RuntimeException('File terlalu besar untuk diedit.');
        }

        $content = (string) $disk->get($path);

        if (! mb_check_encoding($content, 'UTF-8')) {
            throw new RuntimeException('File bukan teks UTF-8 yang valid.');
        }

        return [
            'content' => $content,
            'size' => $disk->size($path),
            'modified' => $disk->lastModified($path),
        ];
    }

    public function saveContent(string $path, string $content, ?Authenticatable $user): FileManagerFile
    {
        $path = $this->storage->normalizePath($path);
        $this->assertEditable($path);

        $diskName = $this->disks->diskNameForPath($path);
        $disk = Storage::disk($diskName);

        if (! $disk->exists($path)) {
            throw new RuntimeException('File tidak ditemukan.');
        }

        $maxBytes = (int) config('file-manager.editable_max_kb', 2048) * 1024;

        if (strlen($content) > $maxBytes) {
            throw new RuntimeException('Isi file melebihi batas edit.');
        }

        if (str_contains($content, "\0")) {
            throw new RuntimeException('Isi file mengandung karakter tidak valid.');
        }

        $temp = dirname($path).'/.'.Str::ulid().'.tmp';
        $disk->put($temp, $content);
        $disk->move($temp, $path);

        $media = FileManagerFile::query()->firstOrNew(['path' => $path]);
        $media->fill([
            'name' => basename($path),
            'folder' => dirname($path),
            'extension' => strtolower(pathinfo($path, PATHINFO_EXTENSION)),
            'mime_type' => $disk->mimeType($path) ?: null,
            'size' => $disk->size($path),
            'disk' => $diskName,
        ]);

        if (! $media->exists) {
            $media->uploaded_by = $user?->id;
        }

        $media->save();

        $this->audit->log('edit', $path, 'success', 'Konten diperbarui.', $user);

        return $media;
    }

    /**
     * Replace an existing file or store the replacement as a copy.
     */
    public function replace(string $path, UploadedFile $file, string $action, ?Authenticatable $user): FileManagerFile
    {
        if (! in_array($action, ['replace', 'copy'], true)) {
            throw new RuntimeException('Aksi replace tidak valid.');
        }

        $path = $this->storage->normalizePath($path);
        $visibility = $this->disks->visibilityForPath($path);
        $diskName = $this->disks->diskName($visibility);
        $disk = Storage::disk($diskName);

        if ($action === 'replace' && ! $disk->exists($path)) {
            throw new RuntimeException('File asal tidak ditemukan.');
        }

        if ($action === 'replace' && $this->references->isUsed($path)) {
            throw new RuntimeException('File masih dipakai konten dan tidak boleh diganti.');
        }

        $maxKb = (int) config('file-manager.max_upload_kb', 51200);

        if ($file->getSize() > $maxKb * 1024) {
            throw new RuntimeException('Ukuran file melebihi batas '.$maxKb.' KB.');
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $sourceExtension = strtolower((string) $file->getClientOriginalExtension());
        $allowed = config('file-manager.allowed_extensions', []);

        if (! in_array($extension, $allowed, true)) {
            throw new RuntimeException('Tipe file target tidak didukung.');
        }

        if ($sourceExtension !== '' && $sourceExtension !== $extension) {
            throw new RuntimeException('Ekstensi file pengganti harus sama dengan file asal.');
        }

        if (in_array($extension, config('file-manager.image_extensions', []), true)
            && ! is_array(@getimagesize($file->getRealPath()))) {
            throw new RuntimeException('File pengganti bukan gambar yang valid.');
        }

        $contents = (string) file_get_contents($file->getRealPath());
        $folder = dirname($path);
        $destination = $path;

        if ($action === 'copy') {
            $destination = $folder.'/'.$this->uniqueName(
                $folder,
                pathinfo($path, PATHINFO_FILENAME).'-edited',
                $extension,
                $diskName,
            );
        }

        $temp = $folder.'/.'.Str::ulid().'.tmp';
        $disk->put($temp, $contents);

        if (! $disk->move($temp, $destination)) {
            throw new RuntimeException('Gagal menyimpan file pengganti.');
        }

        $thumbFolder = (string) config('file-manager.thumb_folder', 'thumbs');
        $thumb = $folder.'/'.$thumbFolder.'/'.basename($destination);

        if ($disk->exists($thumb)) {
            $disk->delete($thumb);
        }

        $media = FileManagerFile::query()->firstOrNew(['path' => $destination]);
        $media->fill([
            'name' => basename($destination),
            'folder' => $folder,
            'extension' => $extension,
            'mime_type' => $disk->mimeType($destination) ?: null,
            'size' => $disk->size($destination),
            'visibility' => $visibility,
            'disk' => $diskName,
        ]);

        if (! $media->exists) {
            $media->uploaded_by = $user?->id;
        }

        $media->save();

        $this->audit->log(
            $action === 'copy' ? 'replace-copy' : 'replace',
            $destination,
            'success',
            $action === 'copy' ? 'Dari '.$path : 'Konten diganti.',
            $user,
        );

        return $media;
    }

    private function assertEditable(string $path): void
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (! in_array($extension, config('file-manager.editable_extensions', []), true)) {
            throw new RuntimeException('Tipe file ini tidak dapat diedit sebagai teks.');
        }
    }

    /**
     * @param  array<int, string>  $paths
     * @return array{deleted: array<int, string>, errors: array<int, string>}
     */
    public function delete(array $paths, ?Authenticatable $user): array
    {
        $deleted = [];
        $errors = [];

        foreach ($paths as $path) {
            try {
                $path = $this->storage->normalizePath((string) $path);
            } catch (Throwable $exception) {
                $errors[] = $exception->getMessage();

                continue;
            }

            $disk = $this->disks->diskForPath($path);

            if (! $disk->exists($path)) {
                $errors[] = 'File tidak ditemukan: '.$path;

                continue;
            }

            $usages = $this->references->findUsages($path);

            if ($usages !== []) {
                $labels = collect($usages)
                    ->map(fn (array $usage) => $usage['label'].($usage['detail'] !== '' ? ': '.$usage['detail'] : ''))
                    ->unique()
                    ->take(3)
                    ->implode(', ');

                $errors[] = 'File masih digunakan ('.$labels.'): '.$path;
                $this->audit->log('delete', $path, 'blocked', 'Dipakai: '.$labels, $user);

                continue;
            }

            try {
                $this->trash->moveToTrash($path, $user);

                $this->audit->log('delete', $path, 'success', 'Dipindahkan ke trash.', $user);
                $deleted[] = $path;
            } catch (Throwable $exception) {
                report($exception);
                $errors[] = 'Gagal menghapus '.$path.': '.$exception->getMessage();
                $this->audit->log('delete', $path, 'failed', $exception->getMessage(), $user);
            }
        }

        return ['deleted' => $deleted, 'errors' => $errors];
    }

    public function createFolder(string $folder, string $name, ?Authenticatable $user = null): string
    {
        $folder = $this->storage->normalizeFolder($folder);
        $name = Str::slug($name);

        if ($name === '') {
            throw new RuntimeException('Nama folder tidak valid.');
        }

        $path = $folder.'/'.$name;

        Storage::disk('public')->makeDirectory($path);

        $this->audit->log('create-folder', $path, 'success', null, $user);

        return $path;
    }

    public function rename(string $path, string $newName, ?Authenticatable $user): string
    {
        $path = $this->storage->normalizePath($path);
        $visibility = $this->disks->visibilityForPath($path);
        $diskName = $this->disks->diskName($visibility);
        $disk = Storage::disk($diskName);

        if (! $disk->exists($path)) {
            throw new RuntimeException('File tidak ditemukan.');
        }

        if ($this->references->isUsed($path)) {
            throw new RuntimeException('File masih digunakan dan tidak boleh di-rename.');
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $base = FileName::base($newName);

        if ($base === '') {
            throw new RuntimeException('Nama file tidak valid.');
        }

        if ($base.'.'.$extension === basename($path)) {
            return $path;
        }

        $newPath = dirname($path).'/'.$this->uniqueName(dirname($path), $base, $extension, $diskName);

        $disk->move($path, $newPath);
        $this->moveThumb($path, $newPath, $diskName);

        FileManagerFile::query()->where('path', $path)->update([
            'path' => $newPath,
            'name' => basename($newPath),
            'folder' => dirname($newPath),
            'disk' => $diskName,
        ]);

        $this->audit->log('rename', $path, 'success', 'Menjadi '.$newPath, $user);

        return $newPath;
    }

    /**
     * @param  array<int, string>  $paths
     * @return array{moved: array<int, string>, errors: array<int, string>}
     */
    public function move(array $paths, string $destinationFolder, ?Authenticatable $user): array
    {
        $destinationFolder = $this->storage->normalizeFolder($destinationFolder);
        $moved = [];
        $errors = [];

        foreach ($paths as $path) {
            try {
                $path = $this->storage->normalizePath((string) $path);
            } catch (Throwable $exception) {
                $errors[] = $exception->getMessage();

                continue;
            }

            $visibility = $this->disks->visibilityForPath($path);
            $diskName = $this->disks->diskName($visibility);
            $disk = Storage::disk($diskName);

            if (! $disk->exists($path)) {
                $errors[] = 'File tidak ditemukan: '.$path;

                continue;
            }

            if ($this->references->isUsed($path)) {
                $errors[] = 'File masih digunakan dan tidak boleh dipindah: '.$path;
                $this->audit->log('move', $path, 'blocked', 'File masih digunakan.', $user);

                continue;
            }

            if (dirname($path) === $destinationFolder) {
                continue;
            }

            $disk->makeDirectory($destinationFolder);
            $name = $this->uniqueName($destinationFolder, pathinfo($path, PATHINFO_FILENAME), pathinfo($path, PATHINFO_EXTENSION), $diskName);
            $newPath = $destinationFolder.'/'.$name;

            try {
                $disk->move($path, $newPath);
                $this->moveThumb($path, $newPath, $diskName);

                FileManagerFile::query()->where('path', $path)->update([
                    'path' => $newPath,
                    'name' => basename($newPath),
                    'folder' => $destinationFolder,
                    'disk' => $diskName,
                ]);

                $this->audit->log('move', $path, 'success', 'Menjadi '.$newPath, $user);
                $moved[] = $newPath;
            } catch (Throwable $exception) {
                report($exception);
                $errors[] = 'Gagal memindah '.$path.': '.$exception->getMessage();
                $this->audit->log('move', $path, 'failed', $exception->getMessage(), $user);
            }
        }

        return ['moved' => $moved, 'errors' => $errors];
    }

    /**
     * @param  array<int, string>  $paths
     * @return array{copied: array<int, string>, errors: array<int, string>}
     */
    public function copy(array $paths, string $destinationFolder, ?Authenticatable $user): array
    {
        $destinationFolder = $this->storage->normalizeFolder($destinationFolder);
        $copied = [];
        $errors = [];

        foreach ($paths as $path) {
            try {
                $path = $this->storage->normalizePath((string) $path);
            } catch (Throwable $exception) {
                $errors[] = $exception->getMessage();

                continue;
            }

            $visibility = $this->disks->visibilityForPath($path);
            $diskName = $this->disks->diskName($visibility);
            $disk = Storage::disk($diskName);

            if (! $disk->exists($path)) {
                $errors[] = 'File tidak ditemukan: '.$path;

                continue;
            }

            $disk->makeDirectory($destinationFolder);
            $name = $this->uniqueName($destinationFolder, pathinfo($path, PATHINFO_FILENAME).'-copy', pathinfo($path, PATHINFO_EXTENSION), $diskName);
            $newPath = $destinationFolder.'/'.$name;

            try {
                $disk->copy($path, $newPath);
                $this->copyThumb($path, $newPath, $diskName);

                $extension = strtolower(pathinfo($newPath, PATHINFO_EXTENSION));

                $media = FileManagerFile::create([
                    'path' => $newPath,
                    'name' => basename($newPath),
                    'folder' => $destinationFolder,
                    'extension' => $extension,
                    'mime_type' => $disk->mimeType($newPath),
                    'size' => $disk->size($newPath),
                    'visibility' => $visibility,
                    'disk' => $diskName,
                    'uploaded_by' => $user?->id,
                ]);

                $this->audit->log('copy', $newPath, 'success', 'Dari '.$path, $user);
                $copied[] = $media->path;
            } catch (Throwable $exception) {
                report($exception);
                $errors[] = 'Gagal menyalin '.$path.': '.$exception->getMessage();
                $this->audit->log('copy', $path, 'failed', $exception->getMessage(), $user);
            }
        }

        return ['copied' => $copied, 'errors' => $errors];
    }

    /**
     * @param  array<int, string>  $paths
     */
    public function compress(array $paths, string $folder, ?string $archiveName, ?Authenticatable $user): FileManagerFile
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi ZIP tidak tersedia di server.');
        }

        $folder = $this->storage->normalizeFolder($folder);
        $privateDisk = $this->disks->privateDiskName();
        $isSuper = (bool) data_get($user, config('file-manager.super_admin_attribute', 'is_super_admin'), false);
        $userId = $user?->getAuthIdentifier();
        $entries = [];
        $hasPrivate = false;

        $canAccess = function (?FileManagerFile $file) use ($isSuper, $userId): bool {
            if ($file === null || $file->visibility === 'public') {
                return true;
            }

            return $isSuper || ($file->uploaded_by !== null && $file->uploaded_by === (string) $userId);
        };

        foreach ($paths as $path) {
            $path = $this->storage->normalizePath((string) $path);
            $record = FileManagerFile::query()->where('path', $path)->first();
            $visibility = $record?->visibility ?? 'public';
            $diskName = $this->disks->diskName($visibility);
            $disk = Storage::disk($diskName);

            if ($disk->exists($path)) {
                if (! $canAccess($record)) {
                    continue;
                }

                $entries[] = [
                    'absolute' => $disk->path($path),
                    'name' => basename($path),
                    'private' => $visibility === 'private',
                ];

                continue;
            }

            if (
                ! Storage::disk('public')->directoryExists($path)
                && ! Storage::disk($privateDisk)->directoryExists($path)
            ) {
                continue;
            }

            $records = FileManagerFile::query()
                ->where('path', 'like', $path.'/%')
                ->get()
                ->keyBy('path');

            foreach (['public', $privateDisk] as $candidateDiskName) {
                $candidateDisk = Storage::disk($candidateDiskName);

                foreach ($candidateDisk->allFiles($path) as $file) {
                    $fileRecord = $records->get($file);
                    $fileVisibility = $fileRecord?->visibility ?? ($candidateDiskName === 'public' ? 'public' : 'private');

                    if ($candidateDiskName !== 'public' && $fileRecord === null) {
                        continue;
                    }

                    if ($fileVisibility === 'private' && ($fileRecord === null || ! $canAccess($fileRecord))) {
                        continue;
                    }

                    $entries[] = [
                        'absolute' => $candidateDisk->path($file),
                        'name' => ltrim(substr($file, strlen(dirname($path))), '/'),
                        'private' => $fileVisibility === 'private',
                    ];

                    $hasPrivate = $hasPrivate || $fileVisibility === 'private';
                }
            }
        }

        $visibility = $hasPrivate ? 'private' : 'public';
        $targetDiskName = $this->disks->diskName($visibility);
        $targetDisk = Storage::disk($targetDiskName);
        $targetDisk->makeDirectory($folder);

        $base = $archiveName !== null && trim($archiveName) !== ''
            ? FileName::base($archiveName)
            : (count($paths) === 1
                ? FileName::base(basename((string) $paths[0]))
                : 'arsip-'.now()->format('Ymd-His'));

        $name = $this->uniqueName($folder, $base, 'zip', $targetDiskName);
        $relativePath = $folder.'/'.$name;
        $zip = new ZipArchive;

        if ($zip->open($targetDisk->path($relativePath), ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuat arsip ZIP.');
        }

        foreach ($entries as $entry) {
            $zip->addFile($entry['absolute'], $entry['name']);
        }

        $zip->close();

        if ($entries === []) {
            $targetDisk->delete($relativePath);
            throw new RuntimeException('Tidak ada file yang bisa dikompres.');
        }

        $media = FileManagerFile::create([
            'path' => $relativePath,
            'name' => $name,
            'folder' => $folder,
            'extension' => 'zip',
            'mime_type' => 'application/zip',
            'size' => $targetDisk->size($relativePath),
            'visibility' => $visibility,
            'disk' => $targetDiskName,
            'uploaded_by' => $user?->id,
        ]);

        $this->audit->log('compress', $relativePath, 'success', count($entries).' item', $user);

        return $media;
    }

    public function deleteFolder(string $folder, ?Authenticatable $user): void
    {
        $folder = $this->storage->normalizeFolder($folder);

        if ($folder === $this->storage->root()) {
            throw new RuntimeException('Folder root tidak dapat dihapus.');
        }

        $diskNames = ['public', $this->disks->privateDiskName()];
        $found = false;

        foreach ($diskNames as $diskName) {
            $disk = Storage::disk($diskName);

            if (! $disk->directoryExists($folder)) {
                continue;
            }

            $found = true;

            if ($disk->files($folder) !== [] || $disk->directories($folder) !== []) {
                throw new RuntimeException('Folder harus kosong sebelum dihapus.');
            }
        }

        if (! $found) {
            throw new RuntimeException('Folder tidak ditemukan.');
        }

        foreach ($diskNames as $diskName) {
            Storage::disk($diskName)->deleteDirectory($folder);
        }

        $this->audit->log('delete-folder', $folder, 'success', null, $user);
    }

    private function moveThumb(string $oldPath, string $newPath, string $diskName = 'public'): void
    {
        $disk = Storage::disk($diskName);
        $thumbFolder = (string) config('file-manager.thumb_folder', 'thumbs');
        $oldThumb = dirname($oldPath).'/'.$thumbFolder.'/'.basename($oldPath);
        $newThumb = dirname($newPath).'/'.$thumbFolder.'/'.basename($newPath);

        if ($disk->exists($oldThumb)) {
            $disk->move($oldThumb, $newThumb);
        }
    }

    private function copyThumb(string $oldPath, string $newPath, string $diskName = 'public'): void
    {
        $disk = Storage::disk($diskName);
        $thumbFolder = (string) config('file-manager.thumb_folder', 'thumbs');
        $oldThumb = dirname($oldPath).'/'.$thumbFolder.'/'.basename($oldPath);
        $newThumb = dirname($newPath).'/'.$thumbFolder.'/'.basename($newPath);

        if ($disk->exists($oldThumb)) {
            $disk->copy($oldThumb, $newThumb);
        }
    }

    private function visibilityFor(string $extension): string
    {
        return 'public';
    }

    private function diskFor(string $path, ?string $visibility = null): Filesystem
    {
        return $this->disks->disk($visibility ?? $this->disks->visibilityForPath($path));
    }

    /**
     * @return array{0: string, 1: bool}
     */
    private function uploadTarget(string $folder, string $base, string $extension, string $diskName = 'public'): array
    {
        $name = $base.'.'.$extension;
        $path = $folder.'/'.$name;
        $exists = Storage::disk($diskName)->exists($path);
        $record = FileManagerFile::query()->where('path', $path)->first();

        if (config('file-manager.duplicate_upload', 'number') === 'replace' && ($exists || $record !== null)) {
            if ($record !== null && $record->visibility !== 'public') {
                return [$this->uniqueName($folder, $base, $extension, $diskName), false];
            }

            if ($this->references->isUsed($path)) {
                throw new RuntimeException('File dengan nama yang sama sedang dipakai konten dan tidak bisa ditimpa.');
            }

            return [$name, true];
        }

        if (! $exists && $record === null) {
            return [$name, false];
        }

        return [$this->uniqueName($folder, $base, $extension, $diskName), false];
    }

    private function deleteThumb(string $path, string $diskName = 'public'): void
    {
        $thumbFolder = (string) config('file-manager.thumb_folder', 'thumbs');
        Storage::disk($diskName)->delete(dirname($path).'/'.$thumbFolder.'/'.basename($path));
    }

    private function clearTrashedState(FileManagerFile $file): void
    {
        if (! $file->exists || ! $file->is_trashed) {
            return;
        }

        Storage::disk('local')->delete(array_values(array_filter([
            $file->trash_path,
            $file->trash_thumb_path,
        ])));

        $file->fill([
            'is_trashed' => false,
            'trashed_at' => null,
            'deleted_by' => null,
            'trash_path' => null,
            'trash_thumb_path' => null,
            'thumb_path' => null,
        ]);
    }

    private function uniqueName(string $folder, string $base, string $extension, string $diskName = 'public'): string
    {
        $name = $base.'.'.$extension;
        $counter = 1;

        while (Storage::disk($diskName)->exists($folder.'/'.$name)) {
            $name = $base.'-'.$counter.'.'.$extension;
            $counter++;
        }

        return $name;
    }
}
