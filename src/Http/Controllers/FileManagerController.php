<?php

namespace Ganadev\FileManager\Http\Controllers;

use Ganadev\FileManager\Http\Interfaces\FileManagerInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class FileManagerController extends Controller
{
    public function __construct(private FileManagerInterface $fileManagerInterface) {}

    public function index(Request $request): View|JsonResponse
    {
        if ($request->header('X-FM-Partial') === '1') {
            return $this->fileManagerInterface->renderPartial(request: $request);
        }

        return $this->fileManagerInterface->renderIndex(request: $request);
    }

    public function browse(Request $request): View
    {
        return $this->fileManagerInterface->renderBrowse(request: $request);
    }

    public function upload(Request $request): JsonResponse
    {
        return $this->fileManagerInterface->upload(request: $request);
    }

    public function deleteItems(Request $request): JsonResponse
    {
        return $this->fileManagerInterface->deleteItems(request: $request);
    }

    public function createFolder(Request $request): JsonResponse
    {
        return $this->fileManagerInterface->createFolder(request: $request);
    }

    public function rename(Request $request): JsonResponse
    {
        return $this->fileManagerInterface->renameItem(request: $request);
    }

    public function move(Request $request): JsonResponse
    {
        return $this->fileManagerInterface->moveItems(request: $request);
    }

    public function copy(Request $request): JsonResponse
    {
        return $this->fileManagerInterface->copyItems(request: $request);
    }

    public function deleteFolder(Request $request): JsonResponse
    {
        return $this->fileManagerInterface->deleteFolder(request: $request);
    }

    public function download(Request $request): StreamedResponse
    {
        return $this->fileManagerInterface->download(request: $request);
    }

    public function preview(Request $request): StreamedResponse
    {
        return $this->fileManagerInterface->preview(request: $request);
    }

    public function toggleFavorite(Request $request): JsonResponse
    {
        return $this->fileManagerInterface->toggleFavorite(request: $request);
    }

    public function updateVisibility(Request $request): JsonResponse
    {
        return $this->fileManagerInterface->updateVisibility(request: $request);
    }

    public function readContent(Request $request): JsonResponse
    {
        return $this->fileManagerInterface->readContent(request: $request);
    }

    public function saveContent(Request $request): JsonResponse
    {
        return $this->fileManagerInterface->saveContent(request: $request);
    }

    public function replaceItem(Request $request): JsonResponse
    {
        return $this->fileManagerInterface->replaceItem(request: $request);
    }

    public function touchRecent(Request $request): JsonResponse
    {
        return $this->fileManagerInterface->touchRecent(request: $request);
    }

    public function diskUsage(Request $request): JsonResponse
    {
        return $this->fileManagerInterface->diskUsage(request: $request);
    }

    public function compress(Request $request): JsonResponse
    {
        return $this->fileManagerInterface->compressItems(request: $request);
    }

    public function usage(Request $request): JsonResponse
    {
        return $this->fileManagerInterface->usage(request: $request);
    }

    public function restore(Request $request, string $id): RedirectResponse
    {
        return $this->fileManagerInterface->restoreTrash(id: $id);
    }

    public function purge(Request $request, string $id): RedirectResponse
    {
        return $this->fileManagerInterface->purgeTrash(id: $id);
    }
}
