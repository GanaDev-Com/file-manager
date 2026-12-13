<?php

namespace Ganadev\FileManager\Http\Interfaces;

use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Interface for file manager related operations.
 */
interface FileManagerInterface
{
    public function renderIndex(Request $request): View;

    public function renderPartial(Request $request): JsonResponse;

    public function renderBrowse(Request $request): View;

    public function upload(Request $request): JsonResponse;

    public function deleteItems(Request $request): JsonResponse;

    public function createFolder(Request $request): JsonResponse;

    public function renameItem(Request $request): JsonResponse;

    public function moveItems(Request $request): JsonResponse;

    public function copyItems(Request $request): JsonResponse;

    public function deleteFolder(Request $request): JsonResponse;

    public function download(Request $request): StreamedResponse;

    public function preview(Request $request): StreamedResponse;

    public function toggleFavorite(Request $request): JsonResponse;

    public function updateVisibility(Request $request): JsonResponse;

    public function readContent(Request $request): JsonResponse;

    public function saveContent(Request $request): JsonResponse;

    public function replaceItem(Request $request): JsonResponse;

    public function touchRecent(Request $request): JsonResponse;

    public function diskUsage(Request $request): JsonResponse;

    public function compressItems(Request $request): JsonResponse;

    public function usage(Request $request): JsonResponse;

    public function restoreTrash(string $id): RedirectResponse;

    public function purgeTrash(string $id): RedirectResponse;
}
