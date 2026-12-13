<?php

namespace Ganadev\FileManager\Services;

use Ganadev\FileManager\Models\FileManagerActivity;
use Ganadev\FileManager\Models\FileManagerFile;
use Illuminate\Contracts\Auth\Authenticatable;

class FileAuditService
{
    public function log(
        string $action,
        string $path,
        string $status,
        ?string $message = null,
        ?Authenticatable $user = null,
    ): FileManagerActivity {
        $file = FileManagerFile::query()->where('path', $path)->first();

        return FileManagerActivity::create([
            'type' => 'audit',
            'user_id' => $user?->id,
            'file_id' => $file?->id,
            'path' => $path,
            'action' => $action,
            'status' => $status,
            'message' => $message,
            'ip_address' => request()->ip(),
        ]);
    }
}
