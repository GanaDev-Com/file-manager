<?php

namespace Ganadev\FileManager\Contracts;

interface MediaUsageResolver
{
    /**
     * @return array<int, array{label: string, detail: string}>
     */
    public function findUsages(string $path): array;

    public function isUsed(string $path): bool;

    /**
     * Replace references to an old path with a new one.
     */
    public function updateReferences(string $oldPath, string $newPath): int;
}
