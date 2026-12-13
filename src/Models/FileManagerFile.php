<?php

namespace Ganadev\FileManager\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FileManagerFile extends Model
{
    use HasUlids;

    protected $table = 'file_manager_files';

    protected $fillable = [
        'path',
        'name',
        'folder',
        'extension',
        'mime_type',
        'size',
        'width',
        'height',
        'visibility',
        'disk',
        'is_trashed',
        'trashed_at',
        'deleted_by',
        'trash_path',
        'thumb_path',
        'trash_thumb_path',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'is_trashed' => 'boolean',
            'trashed_at' => 'datetime',
        ];
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo($this->userModel(), 'deleted_by', 'id');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo($this->userModel(), 'uploaded_by', 'id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(FileManagerActivity::class, 'file_id', 'id');
    }

    private function userModel(): string
    {
        return config('file-manager.user_model') ?: config('auth.providers.users.model');
    }
}
