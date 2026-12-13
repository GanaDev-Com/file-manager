<?php

namespace Ganadev\FileManager\Services;

use Ganadev\FileManager\Contracts\MediaUsageResolver;

class NullMediaUsageResolver implements MediaUsageResolver
{
    public function findUsages(string $path): array
    {
        return [];
    }

    public function isUsed(string $path): bool
    {
        return false;
    }

    public function updateReferences(string $oldPath, string $newPath): int
    {
        return 0;
    }
}
