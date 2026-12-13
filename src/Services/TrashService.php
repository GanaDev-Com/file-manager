<?php

namespace Ganadev\FileManager\Services;

use Ganadev\FileManager\Contracts\MediaUsageResolver;
use Ganadev\FileManager\Models\FileManagerFile;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class TrashService
{
    public function __construct(
        private MediaDiskService $disks,
        private MediaUsageResolver $references,
        private FileAuditService $audit,
    ) {}

    public function moveToTrash(string $path, ?Authenticatable $user = null): FileManagerFile
    {
        $path = $this->normalize($path);
        $file = FileManagerFile::query()->where('path', $path)->first();
        $visibility = $file?->visibility ?? 'public';
        $diskName = $file?->disk ?: $this->disks->diskName($visibility);
        $disk = Storage::disk($diskName);

        if (! $disk->exists($path)) {
            throw new RuntimeException('File tidak ditemukan.');
        }

        $thumbPath = $this->thumbPath($path);
        $trashPath = 'trash/'.now()->format('Ymd').'/'.Str::ulid().'-'.basename($path);
        $this->copyToTrash($path, $trashPath, $diskName);

        $trashThumbPath = null;

        if ($disk->exists($thumbPath)) {
            $trashThumbPath = dirname($trashPath).'/'.Str::ulid().'-thumb-'.basename($path);
            $this->copyToTrash($thumbPath, $trashThumbPath, $diskName);
        }

        $file ??= new FileManagerFile;
        $file->fill([
            'path' => $path,
            'name' => basename($path),
            'folder' => dirname($path),
            'extension' => strtolower(pathinfo($path, PATHINFO_EXTENSION)),
            'mime_type' => $disk->mimeType($path) ?: null,
            'size' => $disk->size($path),
            'visibility' => $visibility,
            'disk' => $diskName,
            'is_trashed' => true,
            'trashed_at' => now(),
            'deleted_by' => $user?->id,
            'trash_path' => $trashPath,
            'thumb_path' => $disk->exists($thumbPath) ? $thumbPath : null,
            'trash_thumb_path' => $trashThumbPath,
        ])->save();

        $disk->delete(array_values(array_filter([$path, $thumbPath])));

        return $file;
    }

    public function restore(FileManagerFile $file, ?Authenticatable $user = null): void
    {
        if (! $file->is_trashed || $file->trash_path === null) {
            throw new RuntimeException('File ini tidak berada di trash.');
        }

        $diskName = $file->disk ?: $this->disks->diskName($file->visibility ?: 'public');
        $disk = Storage::disk($diskName);
        $path = $file->path;
        $thumbPath = $file->thumb_path;

        if ($disk->exists($path)) {
            $strategy = config('file-manager.restore_collision', 'replace');

            if ($strategy === 'replace') {
                if ($this->references->isUsed($path)) {
                    throw new RuntimeException('File dengan path yang sama sedang dipakai konten dan tidak bisa ditimpa.');
                }

                $disk->delete(array_values(array_filter([$path, $this->thumbPath($path)])));
                FileManagerFile::query()->where('path', $path)->whereKeyNot($file->getKey())->delete();
            } else {
                $path = $this->uniqueRestorePath($file, $disk);
                $thumbPath = ($file->thumb_path !== null || $file->trash_thumb_path !== null)
                    ? $this->thumbPath($path)
                    : null;
            }
        }

        $this->copyFromTrash($file->trash_path, $path, $diskName);

        if ($file->trash_thumb_path !== null) {
            $thumbPath = $thumbPath ?: $this->thumbPath($path);
            $this->copyFromTrash($file->trash_thumb_path, $thumbPath, $diskName);
        }

        $this->deleteTrashFiles($file);

        $file->update([
            'path' => $path,
            'name' => basename($path),
            'folder' => dirname($path),
            'thumb_path' => $thumbPath,
            'is_trashed' => false,
            'trashed_at' => null,
            'deleted_by' => null,
            'trash_path' => null,
            'trash_thumb_path' => null,
            'disk' => $diskName,
        ]);

        $this->audit->log('restore', $path, 'success', null, $user);
    }

    public function purge(FileManagerFile $file, ?Authenticatable $user = null): void
    {
        $path = $file->path;
        $this->deleteTrashFiles($file);
        $file->delete();
        $this->audit->log('purge', $path, 'success', null, $user);
    }

    public function purgeExpired(int $days = 30): int
    {
        $count = 0;

        FileManagerFile::query()
            ->where('is_trashed', true)
            ->where('trashed_at', '<', now()->subDays($days))
            ->get()
            ->each(function (FileManagerFile $file) use (&$count) {
                $this->purge($file);
                $count++;
            });

        return $count;
    }

    public function normalize(string $path): string
    {
        return trim(str_replace('\\', '/', $path), '/');
    }

    private function thumbPath(string $path): string
    {
        $thumbFolder = (string) config('file-manager.thumb_folder', 'thumbs');

        return dirname($path).'/'.$thumbFolder.'/'.basename($path);
    }

    private function uniqueRestorePath(FileManagerFile $file, Filesystem $disk): string
    {
        $folder = dirname($file->path);
        $extension = pathinfo($file->path, PATHINFO_EXTENSION);
        $base = pathinfo($file->path, PATHINFO_FILENAME);
        $suffix = $extension !== '' ? '.'.$extension : '';
        $name = $base.$suffix;
        $counter = 1;

        while (
            $disk->exists($folder.'/'.$name)
            || FileManagerFile::query()
                ->where('path', $folder.'/'.$name)
                ->whereKeyNot($file->getKey())
                ->exists()
        ) {
            $name = $base.'-'.$counter.$suffix;
            $counter++;
        }

        return $folder.'/'.$name;
    }

    private function copyToTrash(string $fromPath, string $toPath, string $diskName): void
    {
        $source = Storage::disk($diskName)->readStream($fromPath);

        if (! is_resource($source)) {
            throw new RuntimeException('Gagal membaca file untuk trash.');
        }

        $target = Storage::disk('local');
        $target->makeDirectory(dirname($toPath));

        if (! $target->writeStream($toPath, $source)) {
            fclose($source);
            throw new RuntimeException('Gagal menulis file ke trash.');
        }

        fclose($source);
    }

    private function copyFromTrash(string $fromPath, string $toPath, string $diskName): void
    {
        $source = Storage::disk('local')->readStream($fromPath);

        if (! is_resource($source)) {
            throw new RuntimeException('File trash tidak ditemukan.');
        }

        $target = Storage::disk($diskName);
        $target->makeDirectory(dirname($toPath));

        if (! $target->writeStream($toPath, $source)) {
            fclose($source);
            throw new RuntimeException('Gagal mengembalikan file.');
        }

        fclose($source);
    }

    private function deleteTrashFiles(FileManagerFile $file): void
    {
        $disk = Storage::disk('local');

        $disk->delete(array_values(array_filter([
            $file->trash_path,
            $file->trash_thumb_path,
        ])));
    }
}
