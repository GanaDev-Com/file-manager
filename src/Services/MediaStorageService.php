<?php

namespace Ganadev\FileManager\Services;

use Ganadev\FileManager\Models\FileManagerFile;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class MediaStorageService
{
    public function __construct(private MediaDiskService $disks) {}

    public function root(): string
    {
        return trim((string) config('file-manager.root', 'files/shares'), '/');
    }

    public function normalizeFolder(?string $folder): string
    {
        $root = $this->root();
        $folder = trim(str_replace('\\', '/', (string) $folder), '/');

        if ($folder === '' || $folder === '.' || str_contains($folder, '..')) {
            return $root;
        }

        if ($folder === $root || str_starts_with($folder, $root.'/')) {
            return $folder;
        }

        return $root.'/'.$folder;
    }

    public function normalizePath(string $path): string
    {
        $path = trim(str_replace('\\', '/', $path), '/');

        if (str_contains($path, '..')) {
            throw new \InvalidArgumentException('Path tidak valid.');
        }

        $root = $this->root();

        return str_starts_with($path, $root.'/') ? $path : $root.'/'.$path;
    }

    /**
     * @return array<int, string>
     */
    public function folders(string $folder, bool $includePrivate = true, ?array $allowedPrivateFolders = null): array
    {
        $folder = $this->normalizeFolder($folder);
        $names = collect(Storage::disk('public')->directories($folder))
            ->map(fn (string $path) => basename($path));

        if ($includePrivate) {
            $privateNames = collect(Storage::disk($this->disks->privateDiskName())->directories($folder))
                ->map(fn (string $path) => basename($path));

            if ($allowedPrivateFolders !== null) {
                $privateNames = $privateNames->filter(
                    fn (string $name) => in_array($folder.'/'.$name, $allowedPrivateFolders, true)
                );
            }

            $names = $names->merge($privateNames);
        }

        return $names
            ->reject(fn (string $name) => $name === 'thumbs')
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    public function foldersFor(string $folder, ?Authenticatable $viewer): array
    {
        return $this->folders($folder, true, $this->allowedPrivateFoldersFor($viewer));
    }

    /**
     * @return array<int, string>|null Null means all private folders are allowed.
     */
    public function allowedPrivateFoldersFor(?Authenticatable $viewer): ?array
    {
        if ($viewer === null) {
            return [];
        }

        $attribute = (string) config('file-manager.super_admin_attribute', 'is_super_admin');

        if ((bool) data_get($viewer, $attribute, false)) {
            return null;
        }

        $userId = $viewer->getAuthIdentifier();

        if ($userId === null) {
            return [];
        }

        $root = $this->root();
        $paths = FileManagerFile::query()
            ->where('visibility', 'private')
            ->where('is_trashed', false)
            ->where('uploaded_by', (string) $userId)
            ->pluck('path');

        $folders = [];

        foreach ($paths as $path) {
            $folder = dirname((string) $path);

            while ($folder !== '.' && $folder !== '' && ($folder === $root || str_starts_with($folder.'/', $root.'/'))) {
                $folders[$folder] = true;

                if ($folder === $root) {
                    break;
                }

                $folder = dirname($folder);
            }
        }

        return array_keys($folders);
    }

    /**
     * @param  array<int, string>  $extensions
     */
    public function files(
        string $folder,
        string $search = '',
        string $sort = 'modified',
        string $direction = 'desc',
        ?string $type = null,
        array $extensions = [],
        bool $includePrivate = true,
        ?Authenticatable $viewer = null,
    ): Collection {
        $folder = $this->normalizeFolder($folder);
        $allowed = $extensions !== [] ? $extensions : config('file-manager.allowed_extensions', []);
        $search = strtolower(trim($search));

        $publicPaths = collect(Storage::disk('public')->files($folder))
            ->filter(fn (string $path) => $this->matches($path, $allowed, $search, $type))
            ->values();

        $entries = $publicPaths->map(fn (string $path) => [
            'path' => $path,
            'disk' => 'public',
            'visibility' => 'public',
        ]);

        if ($includePrivate) {
            $privatePaths = collect(Storage::disk($this->disks->privateDiskName())->files($folder))
                ->filter(fn (string $path) => $this->matches($path, $allowed, $search, $type));

            $records = FileManagerFile::query()
                ->whereIn('path', $privatePaths->all())
                ->get()
                ->keyBy('path');

            $privateEntries = $privatePaths
                ->filter(function (string $path) use ($records, $viewer) {
                    $record = $records->get($path);

                    return $record !== null
                        && $record->visibility === 'private'
                        && $this->canAccess($record, $viewer);
                })
                ->map(fn (string $path) => [
                    'path' => $path,
                    'disk' => $this->disks->privateDiskName(),
                    'visibility' => 'private',
                ]);

            $entries = $entries->merge($privateEntries);
        }

        $records = FileManagerFile::query()
            ->whereIn('path', $entries->pluck('path')->all())
            ->get()
            ->keyBy('path');

        return $entries
            ->filter(function (array $entry) use ($records) {
                $record = $records->get($entry['path']);

                return $record === null || $record->visibility === $entry['visibility'];
            })
            ->map(fn (array $entry) => $this->metadata($entry['path'], $entry['visibility'], $entry['disk']))
            ->sortBy($sort, SORT_REGULAR, strtolower($direction) === 'desc')
            ->values();
    }

    /**
     * @param  array<int, string>  $paths
     * @param  array<int, string>  $extensions
     */
    public function filesByPaths(
        array $paths,
        string $search = '',
        string $sort = 'modified',
        string $direction = 'desc',
        ?string $type = null,
        array $extensions = [],
        ?Authenticatable $viewer = null,
    ): Collection {
        $allowed = $extensions !== [] ? $extensions : config('file-manager.allowed_extensions', []);
        $search = strtolower(trim($search));

        $paths = collect($paths)
            ->map(fn (string $path) => trim(str_replace('\\', '/', $path), '/'))
            ->filter(fn (string $path) => $path !== '' && ! str_contains($path, '..'))
            ->unique()
            ->values();

        $records = FileManagerFile::query()
            ->whereIn('path', $paths->all())
            ->get()
            ->keyBy('path');

        return $paths
            ->map(function (string $path) use ($records) {
                $record = $records->get($path);
                $visibility = $record?->visibility ?? 'public';
                $disk = $this->disks->diskName($visibility);

                return [
                    'path' => $path,
                    'visibility' => $visibility,
                    'disk' => $disk,
                    'record' => $record,
                ];
            })
            ->filter(fn (array $entry) => $this->matches($entry['path'], $allowed, $search, $type))
            ->filter(fn (array $entry) => Storage::disk($entry['disk'])->exists($entry['path']))
            ->filter(fn (array $entry) => $entry['visibility'] === 'public' || $this->canAccess($entry['record'], $viewer))
            ->map(fn (array $entry) => $this->metadata($entry['path'], $entry['visibility'], $entry['disk']))
            ->sortBy($sort, SORT_REGULAR, strtolower($direction) === 'desc')
            ->values();
    }

    /**
     * @param  array<int, string>  $extensions
     */
    private function matches(string $path, array $extensions, string $search, ?string $type): bool
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (! in_array($extension, $extensions, true)) {
            return false;
        }

        if ($search !== '' && ! str_contains(strtolower(basename($path)), $search)) {
            return false;
        }

        return $type === null || $type === '' || $extension === strtolower($type);
    }

    private function canAccess(?FileManagerFile $file, ?Authenticatable $viewer): bool
    {
        if ($file === null || $file->visibility === 'public') {
            return true;
        }

        if ($viewer === null) {
            return false;
        }

        return (bool) data_get($viewer, config('file-manager.super_admin_attribute', 'is_super_admin'), false)
            || ($file->uploaded_by !== null && $file->uploaded_by === (string) $viewer->getAuthIdentifier());
    }

    /**
     * @return array{path: string, name: string, folder: string, url: string, size: int, mime: string|null, extension: string, modified: int, width: int|null, height: int|null, visibility: string, disk: string}
     */
    private function metadata(string $path, string $visibility, string $diskName): array
    {
        $disk = Storage::disk($diskName);
        $width = null;
        $height = null;
        $absolute = $disk->path($path);

        if (is_file($absolute)) {
            $dimensions = @getimagesize($absolute);

            if (is_array($dimensions)) {
                $width = $dimensions[0];
                $height = $dimensions[1];
            }
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return [
            'path' => $path,
            'name' => basename($path),
            'folder' => dirname($path),
            'url' => $this->disks->url($path, $visibility),
            'size' => $disk->size($path),
            'mime' => $disk->mimeType($path),
            'extension' => $extension,
            'modified' => $disk->lastModified($path),
            'width' => $width,
            'height' => $height,
            'visibility' => $visibility,
            'disk' => $diskName,
        ];
    }

    /**
     * @return array<int, array{name: string, path: string, children: array<int, mixed>}>
     */
    public function tree(?string $folder = null, int $depth = 3, ?Authenticatable $viewer = null): array
    {
        return $this->buildTree(
            $this->normalizeFolder($folder ?? $this->root()),
            $depth,
            $this->allowedPrivateFoldersFor($viewer),
        );
    }

    /**
     * @param  array<int, string>|null  $allowedPrivateFolders
     * @return array<int, array{name: string, path: string, children: array<int, mixed>}>
     */
    private function buildTree(string $folder, int $depth, ?array $allowedPrivateFolders): array
    {
        if ($depth <= 0) {
            return [];
        }

        return collect($this->folders($folder, true, $allowedPrivateFolders))
            ->map(fn (string $name) => [
                'name' => $name,
                'path' => $folder.'/'.$name,
                'children' => $this->buildTree($folder.'/'.$name, $depth - 1, $allowedPrivateFolders),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array{files: int, size: int}
     */
    public function stats(?string $folder = null): array
    {
        $folder = $this->normalizeFolder($folder ?? $this->root());
        $extensions = config('file-manager.allowed_extensions', []);
        $thumbFolder = (string) config('file-manager.thumb_folder', 'thumbs');
        $files = 0;
        $size = 0;

        foreach (['public', $this->disks->privateDiskName()] as $diskName) {
            $disk = Storage::disk($diskName);

            foreach ($disk->allFiles($folder) as $path) {
                if (str_contains($path, '/'.$thumbFolder.'/')) {
                    continue;
                }

                if (! in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), $extensions, true)) {
                    continue;
                }

                $files++;
                $size += $disk->size($path);
            }
        }

        return ['files' => $files, 'size' => $size];
    }

    /**
     * @return array<int, array{label: string, path: string}>
     */
    public function allFolders(?Authenticatable $viewer = null): array
    {
        $root = $this->root();
        $folders = [['label' => 'Media (root)', 'path' => $root]];
        $allowedPrivateFolders = $this->allowedPrivateFoldersFor($viewer);

        $walk = function (string $folder) use (&$walk, &$folders, $root, $allowedPrivateFolders) {
            foreach ($this->folders($folder, true, $allowedPrivateFolders) as $name) {
                $path = $folder.'/'.$name;
                $folders[] = [
                    'label' => trim(substr($path, strlen($root)), '/'),
                    'path' => $path,
                ];
                $walk($path);
            }
        };

        $walk($root);

        return $folders;
    }

    /**
     * @return array<int, array{extension: string, files: int, size: int}>
     */
    public function usageByType(): array
    {
        $root = $this->root();
        $extensions = config('file-manager.allowed_extensions', []);
        $thumbFolder = (string) config('file-manager.thumb_folder', 'thumbs');
        $groups = [];

        foreach (['public', $this->disks->privateDiskName()] as $diskName) {
            $disk = Storage::disk($diskName);

            foreach ($disk->allFiles($root) as $path) {
                if (str_contains($path, '/'.$thumbFolder.'/')) {
                    continue;
                }

                $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

                if (! in_array($extension, $extensions, true)) {
                    continue;
                }

                $groups[$extension] ??= ['extension' => $extension, 'files' => 0, 'size' => 0];
                $groups[$extension]['files']++;
                $groups[$extension]['size'] += $disk->size($path);
            }
        }

        usort($groups, fn (array $a, array $b) => $b['size'] <=> $a['size']);

        return array_values($groups);
    }

    /**
     * @return array{total: array{files: int, size: int}, types: array<int, array{extension: string, files: int, size: int}>, largest: array<int, array{path: string, name: string, folder: string, extension: string, size: int, visibility: string, disk: string}>}
     */
    public function diskUsage(?Authenticatable $viewer = null): array
    {
        $root = $this->root();
        $extensions = config('file-manager.allowed_extensions', []);
        $thumbFolder = (string) config('file-manager.thumb_folder', 'thumbs');
        $limit = max(1, (int) config('file-manager.largest_files_limit', 20));
        $attribute = (string) config('file-manager.super_admin_attribute', 'is_super_admin');
        $isSuper = (bool) data_get($viewer, $attribute, false);
        $userId = $viewer?->getAuthIdentifier();
        $files = 0;
        $size = 0;
        $groups = [];
        $largest = [];

        foreach (['public', $this->disks->privateDiskName()] as $diskName) {
            $disk = Storage::disk($diskName);
            $paths = collect($disk->allFiles($root));
            $records = $diskName === 'public'
                ? collect()
                : FileManagerFile::query()->whereIn('path', $paths->all())->get()->keyBy('path');

            foreach ($paths as $path) {
                if (str_contains($path, '/'.$thumbFolder.'/')) {
                    continue;
                }

                $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

                if (! in_array($extension, $extensions, true)) {
                    continue;
                }

                $fileSize = $disk->size($path);
                $files++;
                $size += $fileSize;
                $groups[$extension] ??= ['extension' => $extension, 'files' => 0, 'size' => 0];
                $groups[$extension]['files']++;
                $groups[$extension]['size'] += $fileSize;

                if ($diskName !== 'public') {
                    $record = $records->get($path);

                    if (
                        $record === null
                        || $record->visibility !== 'private'
                        || (! $isSuper && ($record->uploaded_by === null || (string) $record->uploaded_by !== (string) $userId))
                    ) {
                        continue;
                    }
                }

                $largest[] = [
                    'path' => $path,
                    'name' => basename($path),
                    'folder' => dirname($path),
                    'extension' => $extension,
                    'size' => $fileSize,
                    'visibility' => $diskName === 'public' ? 'public' : 'private',
                    'disk' => $diskName,
                ];
            }
        }

        usort($groups, fn (array $a, array $b) => $b['size'] <=> $a['size']);
        usort($largest, fn (array $a, array $b) => $b['size'] <=> $a['size']);

        return [
            'total' => ['files' => $files, 'size' => $size],
            'types' => array_values($groups),
            'largest' => array_slice($largest, 0, $limit),
        ];
    }

    /**
     * @return Collection<int, array{path: string, name: string, folder: string, extension: string, size: int, visibility: string, disk: string}>
     */
    public function largestFiles(int $limit = 20, ?Authenticatable $viewer = null): Collection
    {
        $root = $this->root();
        $extensions = config('file-manager.allowed_extensions', []);
        $isSuper = (bool) data_get($viewer, config('file-manager.super_admin_attribute', 'is_super_admin'), false);
        $userId = $viewer?->getAuthIdentifier();
        $rows = collect();

        foreach (['public', $this->disks->privateDiskName()] as $diskName) {
            $disk = Storage::disk($diskName);
            $thumbFolder = (string) config('file-manager.thumb_folder', 'thumbs');

            $paths = collect($disk->allFiles($root))
                ->filter(fn (string $path) => in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), $extensions, true))
                ->reject(fn (string $path) => str_contains($path, '/'.$thumbFolder.'/'));

            $records = $diskName === 'public'
                ? collect()
                : FileManagerFile::query()->whereIn('path', $paths->all())->get()->keyBy('path');

            foreach ($paths as $path) {
                if ($diskName !== 'public') {
                    $record = $records->get($path);

                    if ($record === null || $record->visibility !== 'private') {
                        continue;
                    }

                    if (! $isSuper && ($record->uploaded_by === null || (string) $record->uploaded_by !== (string) $userId)) {
                        continue;
                    }
                }

                $rows->push([
                    'path' => $path,
                    'name' => basename($path),
                    'folder' => dirname($path),
                    'extension' => strtolower(pathinfo($path, PATHINFO_EXTENSION)),
                    'size' => $disk->size($path),
                    'visibility' => $diskName === 'public' ? 'public' : 'private',
                    'disk' => $diskName,
                ]);
            }
        }

        return $rows->sortByDesc('size')->take($limit)->values();
    }

    public function paginate(Collection $files, int $perPage, int $page, string $path): LengthAwarePaginator
    {
        $page = max(1, $page);
        $perPage = max(1, $perPage);

        return new LengthAwarePaginator(
            $files->slice(($page - 1) * $perPage, $perPage)->values(),
            $files->count(),
            $perPage,
            $page,
            ['path' => $path],
        );
    }

    /**
     * @return array<int, array{label: string, path: string}>
     */
    public function breadcrumbs(string $folder): array
    {
        $folder = $this->normalizeFolder($folder);
        $root = $this->root();
        $crumbs = [['label' => 'Media', 'path' => $root]];

        if ($folder === $root) {
            return $crumbs;
        }

        $relative = trim(substr($folder, strlen($root)), '/');
        $current = $root;

        foreach (explode('/', $relative) as $segment) {
            $current .= '/'.$segment;
            $crumbs[] = ['label' => $segment, 'path' => $current];
        }

        return $crumbs;
    }
}
