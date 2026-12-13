<?php

namespace Ganadev\FileManager\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FileManagerActivity extends Model
{
    use HasUlids;

    protected $table = 'file_manager_activities';

    protected $fillable = [
        'type',
        'user_id',
        'file_id',
        'path',
        'target_path',
        'action',
        'status',
        'message',
        'ip_address',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo($this->userModel(), 'user_id', 'id');
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(FileManagerFile::class, 'file_id', 'id');
    }

    private function userModel(): string
    {
        return config('file-manager.user_model') ?: config('auth.providers.users.model');
    }
}
