<?php

namespace Ganadev\FileManager\Services;

use Ganadev\FileManager\Models\FileManagerFile;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

class MediaDiskService
{
    public function privateDiskName(): string
    {
        return (string) config('file-manager.private_disk', 'file-manager-private');
    }

    public function diskName(string $visibility): string
    {
        return $visibility === 'private' ? $this->privateDiskName() : 'public';
    }

    public function disk(string $visibility): Filesystem
    {
        return Storage::disk($this->diskName($visibility));
    }

    public function visibilityForPath(string $path): string
    {
        return FileManagerFile::query()->where('path', $path)->value('visibility') ?: 'public';
    }

    public function diskForPath(string $path): Filesystem
    {
        return $this->disk($this->visibilityForPath($path));
    }

    public function diskNameForPath(string $path): string
    {
        return $this->diskName($this->visibilityForPath($path));
    }

    public function url(string $path, string $visibility): string
    {
        if ($visibility === 'private') {
            return route(config('file-manager.route_name', 'admin.file-manager').'.items.preview', ['path' => $path]);
        }

        return asset('storage/'.$path);
    }
}
