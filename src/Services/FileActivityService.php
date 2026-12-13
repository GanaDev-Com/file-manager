<?php

namespace Ganadev\FileManager\Services;

use Ganadev\FileManager\Models\FileManagerActivity;
use Ganadev\FileManager\Models\FileManagerFile;
use Illuminate\Contracts\Auth\Authenticatable;

class FileActivityService
{
    public function toggleFavorite(string $path, Authenticatable $user): bool
    {
        $file = FileManagerFile::query()->where('path', $path)->first();

        $existing = FileManagerActivity::query()
            ->where('type', 'favorite')
            ->where('user_id', $user->getAuthIdentifier())
            ->where('path', $path)
            ->first();

        if ($existing) {
            $existing->delete();

            return false;
        }

        FileManagerActivity::create([
            'type' => 'favorite',
            'user_id' => $user->getAuthIdentifier(),
            'file_id' => $file?->id,
            'path' => $path,
        ]);

        return true;
    }

    public function touchRecent(string $path, Authenticatable $user): void
    {
        $file = FileManagerFile::query()->where('path', $path)->first();

        $activity = FileManagerActivity::query()
            ->where('type', 'recent')
            ->where('user_id', $user->getAuthIdentifier())
            ->where('path', $path)
            ->first();

        if ($activity) {
            $activity->touch();

            return;
        }

        FileManagerActivity::create([
            'type' => 'recent',
            'user_id' => $user->getAuthIdentifier(),
            'file_id' => $file?->id,
            'path' => $path,
        ]);
    }

    /**
     * @return array<int, string>
     */
    public function favoritePaths(Authenticatable $user): array
    {
        return FileManagerActivity::query()
            ->where('type', 'favorite')
            ->where('user_id', $user->getAuthIdentifier())
            ->orderByDesc('created_at')
            ->pluck('path')
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public function recentPaths(Authenticatable $user, int $limit = 50): array
    {
        return FileManagerActivity::query()
            ->where('type', 'recent')
            ->where('user_id', $user->getAuthIdentifier())
            ->orderByDesc('updated_at')
            ->limit($limit)
            ->pluck('path')
            ->all();
    }
}
