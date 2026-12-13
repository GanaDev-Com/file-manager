<?php

namespace Ganadev\FileManager\Services;

use Ganadev\FileManager\Models\FileManagerFile;
use Illuminate\Contracts\Auth\Authenticatable;

class FileAccessService
{
    public function isSuperAdmin(?Authenticatable $user): bool
    {
        $attribute = (string) config('file-manager.super_admin_attribute', 'is_super_admin');

        return (bool) data_get($user, $attribute, false);
    }

    public function userId(?Authenticatable $user): ?string
    {
        $id = $user?->getAuthIdentifier();

        return $id === null ? null : (string) $id;
    }

    public function find(string $path): ?FileManagerFile
    {
        return FileManagerFile::query()->where('path', $path)->first();
    }

    public function canView(string $path, ?Authenticatable $user): bool
    {
        $file = $this->find($path);

        if ($file === null || $file->visibility === 'public') {
            return true;
        }

        return $this->isSuperAdmin($user) || ($file->uploaded_by !== null && $file->uploaded_by === $this->userId($user));
    }

    public function canManage(string $path, ?Authenticatable $user): bool
    {
        $file = $this->find($path);

        if ($file === null) {
            return $this->isSuperAdmin($user);
        }

        return $this->isSuperAdmin($user)
            || ($file->uploaded_by !== null && $file->uploaded_by === $this->userId($user));
    }

    public function canToggleVisibility(string $path, ?Authenticatable $user): bool
    {
        $file = $this->find($path);

        if ($file === null) {
            return $this->isSuperAdmin($user);
        }

        return $this->isSuperAdmin($user) || ($file->uploaded_by !== null && $file->uploaded_by === $this->userId($user));
    }

    public function isOwner(string $path, ?Authenticatable $user): bool
    {
        $file = $this->find($path);

        return $file !== null && $file->uploaded_by !== null && $file->uploaded_by === $this->userId($user);
    }
}
