<?php

namespace Ganadev\FileManager\Http\UseCases;

use Ganadev\FileManager\Contracts\MediaUsageResolver;
use Ganadev\FileManager\Http\Interfaces\FileManagerInterface;
use Ganadev\FileManager\Models\FileManagerActivity;
use Ganadev\FileManager\Models\FileManagerFile;
use Ganadev\FileManager\Services\FileAccessService;
use Ganadev\FileManager\Services\FileActivityService;
use Ganadev\FileManager\Services\MediaCommandService;
use Ganadev\FileManager\Services\MediaDiskService;
use Ganadev\FileManager\Services\MediaStorageService;
use Ganadev\FileManager\Services\TrashService;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

final class FileManagerUseCase implements FileManagerInterface
{
    public function __construct(
        private TrashService $trashService,
        private MediaStorageService $storage,
        private MediaCommandService $commands,
        private MediaUsageResolver $references,
        private FileActivityService $activities,
        private FileAccessService $access,
        private MediaDiskService $disks,
    ) {}

    public function renderIndex(Request $request): View
    {
        return view('file-manager::pages.index', $this->buildIndexData($request));
    }

    public function renderPartial(Request $request): JsonResponse
    {
        $data = $this->buildIndexData($request);
        $isFiles = in_array($data['mode'], ['files', 'favorites', 'recent'], true);
        $files = $data['fileMeta'] ?? [];

        return response()->json([
            'url' => $request->fullUrl(),
            'header' => view('file-manager::pages._header', $data)->render(),
            'sidebar' => view('file-manager::pages._sidebar', $data)->render(),
            'main' => view('file-manager::pages._main', $data)->render(),
            'meta' => [
                'mode' => $data['mode'],
                'folder' => $data['folder'],
                'isFiles' => $isFiles,
                'view' => $data['view'],
                'perPage' => $data['perPage'],
                'files' => $files,
                'paths' => collect($files)->pluck('path')->all(),
                'favorites' => $data['favoritePaths'],
                'folders' => $data['allFolders'],
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildIndexData(Request $request): array
    {
        $mode = (string) $request->query('mode', 'files');

        if ($request->query('tab') === 'trash') {
            $mode = 'trash';
        }

        $mode = in_array($mode, ['files', 'trash', 'activity', 'disk', 'favorites', 'recent'], true)
            ? $mode
            : 'files';

        $folder = $this->storage->normalizeFolder((string) $request->query('folder', ''));
        $search = (string) $request->query('q', '');
        $sort = in_array($request->query('sort'), ['name', 'size', 'modified', 'type'], true)
            ? (string) $request->query('sort')
            : 'modified';
        $direction = $request->query('dir') === 'asc' ? 'asc' : 'desc';
        $type = (string) $request->query('type', '');
        $view = $request->query('view') === 'grid' ? 'grid' : 'list';
        $perPage = (int) $request->query('per_page', (int) config('file-manager.per_page', 25));
        $perPage = in_array($perPage, [25, 50, 100], true) ? $perPage : 25;
        $filter = in_array($mode, ['favorites', 'recent'], true) ? $mode : '';
        $user = $this->currentUser();
        $isSuperAdmin = $this->access->isSuperAdmin($user);
        $diskUsage = $mode === 'disk' ? $this->storage->diskUsage($user) : null;
        $stats = $diskUsage['total'] ?? $this->storage->stats();

        $data = [
            'mode' => $mode,
            'folder' => $folder,
            'isSuperAdmin' => $isSuperAdmin,
            'search' => $search,
            'sort' => $sort,
            'direction' => $direction,
            'type' => $type,
            'view' => $view,
            'perPage' => $perPage,
            'filter' => $filter,
            'root' => $this->storage->root(),
            'favoritePaths' => $user ? $this->activities->favoritePaths($user) : [],
            'breadcrumbs' => $this->storage->breadcrumbs($folder),
            'tree' => $this->storage->tree(viewer: $user),
            'folders' => $this->storage->foldersFor($folder, $user),
            'allFolders' => $this->storage->allFolders($user),
            'stats' => $stats,
        ];

        if ($mode === 'trash') {
            $query = FileManagerFile::query()
                ->where('is_trashed', true)
                ->with('deletedBy')
                ->orderByDesc('trashed_at');

            if (! $isSuperAdmin) {
                $userId = $this->access->userId($user);
                $query->where(function ($inner) use ($userId) {
                    $inner->where('visibility', 'public')
                        ->orWhere('uploaded_by', $userId);
                });
            }

            $data['trashItems'] = $query
                ->paginate(20, ['*'], 'trash_page')
                ->through(function (FileManagerFile $item) use ($user): FileManagerFile {
                    $item->can_manage = $this->access->canManage($item->path, $user);

                    return $item;
                });
        } elseif ($mode === 'activity') {
            $query = FileManagerActivity::query()
                ->where('type', 'audit')
                ->with('user')
                ->latest();

            if (! $isSuperAdmin) {
                $userId = $this->access->userId($user);
                $hiddenPaths = FileManagerFile::query()
                    ->where('visibility', 'private')
                    ->where(function ($inner) use ($userId) {
                        $inner->whereNull('uploaded_by')
                            ->orWhere('uploaded_by', '!=', $userId);
                    })
                    ->pluck('path');

                $query->whereNotIn('path', $hiddenPaths);
            }

            $data['logs'] = $query->paginate(30, ['*'], 'activity_page');
        } elseif ($mode === 'disk') {
            $data['diskTypes'] = $diskUsage['types'] ?? [];
            $data['largestFiles'] = collect($diskUsage['largest'] ?? [])
                ->map(function (array $file) use ($user): array {
                    $file['can_manage'] = $this->access->canManage($file['path'], $user);

                    return $file;
                });
        } else {
            if ($user && $filter === 'favorites') {
                $files = $this->storage->filesByPaths(
                    $this->activities->favoritePaths($user),
                    $search,
                    $sort,
                    $direction,
                    $type,
                    viewer: $user,
                );
            } elseif ($user && $filter === 'recent') {
                $files = $this->storage->filesByPaths(
                    $this->activities->recentPaths($user),
                    $search,
                    $sort,
                    $direction,
                    $type,
                    viewer: $user,
                );
            } else {
                $files = $this->storage->files(
                    $folder,
                    $search,
                    $sort,
                    $direction,
                    $type,
                    viewer: $user,
                );
            }

            $data['files'] = $this->storage->paginate(
                $files,
                $perPage,
                (int) $request->query('page', 1),
                route(config('file-manager.route_name', 'admin.file-manager').'.index'),
            );
            $data['fileMeta'] = collect($data['files']->items())
                ->map(function (array $file) use ($user) {
                    $file['can_manage'] = $this->access->canManage($file['path'], $user);
                    $file['can_toggle'] = $this->access->canToggleVisibility($file['path'], $user);

                    return $file;
                })
                ->values()
                ->all();
        }

        return $data;
    }

    public function renderBrowse(Request $request): View
    {
        $folder = $this->storage->normalizeFolder((string) $request->query('folder', ''));
        $search = (string) $request->query('q', '');
        $type = (string) $request->query('type', 'Images');
        $extensions = $this->pickerExtensions($request);

        $max = (int) $request->query('max', 0);
        $perPage = max(1, (int) config('file-manager.picker_per_page', 40));
        $page = max(1, (int) $request->query('picker_page', 1));

        $allFiles = $this->storage->files(
            $folder,
            $search,
            extensions: $extensions,
            includePrivate: false,
            viewer: $this->currentUser(),
        );

        $files = new LengthAwarePaginator(
            $allFiles->forPage($page, $perPage)->values(),
            $allFiles->count(),
            $perPage,
            $page,
            [
                'path' => route(config('file-manager.route_name', 'admin.file-manager').'.browse'),
                'pageName' => 'picker_page',
            ],
        );
        $files->appends(collect($request->query())->except('picker_page')->all());

        return view('file-manager::pages.browse', [
            'folder' => $folder,
            'search' => $search,
            'type' => $type,
            'extensions' => $extensions,
            'max' => $max > 0 ? $max : null,
            'breadcrumbs' => $this->storage->breadcrumbs($folder),
            'folders' => $this->storage->folders($folder, false),
            'files' => $files,
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function pickerExtensions(Request $request): array
    {
        $allowed = config('file-manager.allowed_extensions', []);
        $raw = (string) $request->query('extensions', '');

        if ($raw === '' && $request->query('type') === 'Images') {
            $raw = implode(',', config('file-manager.image_extensions', []));
        }

        $extensions = collect(explode(',', strtolower($raw)))
            ->map(fn (string $extension) => ltrim(trim($extension), '.'))
            ->filter(fn (string $extension) => $extension !== '' && in_array($extension, $allowed, true))
            ->unique()
            ->values()
            ->all();

        return $extensions !== [] ? $extensions : config('file-manager.image_extensions', []);
    }

    public function upload(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'file' => ['required', 'file', 'max:'.(int) config('file-manager.max_upload_kb', 51200)],
            'folder' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->all()], 422);
        }

        try {
            $media = $this->commands->upload(
                $request->file('file'),
                (string) $request->input('folder', ''),
                $this->currentUser(),
            );
        } catch (Throwable $exception) {
            return response()->json(['errors' => [$exception->getMessage()]], 422);
        }

        return response()->json([
            'path' => $media->path,
            'url' => asset('storage/'.$media->path),
            'name' => $media->name,
            'size' => $media->size,
        ]);
    }

    public function deleteItems(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'paths' => ['required', 'array', 'min:1'],
            'paths.*' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->all()], 422);
        }

        $user = $this->currentUser();

        foreach ($request->input('paths', []) as $path) {
            $normalized = $this->storage->normalizePath((string) $path);

            if (! $this->access->canManage($normalized, $user)) {
                return $this->forbidden();
            }
        }

        $result = $this->commands->delete($request->input('paths', []), $user);

        return response()->json($result, $result['errors'] === [] ? 200 : 422);
    }

    public function createFolder(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'folder' => ['nullable', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:100'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->all()], 422);
        }

        try {
            $path = $this->commands->createFolder(
                (string) $request->input('folder', ''),
                (string) $request->input('name'),
                $this->currentUser(),
            );
        } catch (Throwable $exception) {
            return response()->json(['errors' => [$exception->getMessage()]], 422);
        }

        return response()->json(['path' => $path]);
    }

    public function renameItem(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'path' => ['required', 'string'],
            'name' => ['required', 'string', 'max:200'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->all()], 422);
        }

        $user = $this->currentUser();
        $path = (string) $request->input('path');

        if (! $this->access->canManage($path, $user)) {
            return $this->forbidden();
        }

        try {
            $path = $this->commands->rename(
                $path,
                (string) $request->input('name'),
                $user,
            );
        } catch (Throwable $exception) {
            return response()->json(['errors' => [$exception->getMessage()]], 422);
        }

        return response()->json(['path' => $path]);
    }

    public function moveItems(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'paths' => ['required', 'array', 'min:1'],
            'paths.*' => ['required', 'string'],
            'folder' => ['required', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->all()], 422);
        }

        $user = $this->currentUser();

        foreach ($request->input('paths', []) as $path) {
            if (! $this->access->canManage($this->storage->normalizePath((string) $path), $user)) {
                return $this->forbidden();
            }
        }

        $result = $this->commands->move(
            $request->input('paths', []),
            (string) $request->input('folder'),
            $user,
        );

        return response()->json($result, $result['errors'] === [] ? 200 : 422);
    }

    public function copyItems(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'paths' => ['required', 'array', 'min:1'],
            'paths.*' => ['required', 'string'],
            'folder' => ['required', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->all()], 422);
        }

        $user = $this->currentUser();

        foreach ($request->input('paths', []) as $path) {
            if (! $this->access->canView($this->storage->normalizePath((string) $path), $user)) {
                return $this->forbidden();
            }
        }

        $result = $this->commands->copy(
            $request->input('paths', []),
            (string) $request->input('folder'),
            $user,
        );

        return response()->json($result, $result['errors'] === [] ? 200 : 422);
    }

    public function deleteFolder(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'folder' => ['required', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->all()], 422);
        }

        if (! $this->access->isSuperAdmin($this->currentUser())) {
            return $this->forbidden();
        }

        try {
            $this->commands->deleteFolder((string) $request->input('folder'), $this->currentUser());
        } catch (Throwable $exception) {
            return response()->json(['errors' => [$exception->getMessage()]], 422);
        }

        return response()->json(['deleted' => true]);
    }

    public function download(Request $request): StreamedResponse
    {
        $path = $this->storage->normalizePath((string) $request->query('path', ''));

        if (! $this->access->canView($path, $this->currentUser())) {
            abort(403);
        }

        $disk = $this->disks->diskForPath($path);

        if (! $disk->exists($path)) {
            abort(404);
        }

        return $disk->download($path, basename($path));
    }

    public function toggleFavorite(Request $request): JsonResponse
    {
        $user = $this->currentUser();

        if (! $user) {
            return response()->json(['errors' => ['Tidak terautentikasi.']], 401);
        }

        $validator = Validator::make($request->all(), [
            'path' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->all()], 422);
        }

        $path = (string) $request->input('path');

        if (! $this->access->canView($path, $user)) {
            return $this->forbidden();
        }

        return response()->json([
            'favorite' => $this->activities->toggleFavorite($path, $user),
        ]);
    }

    public function updateVisibility(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'path' => ['required', 'string'],
            'visibility' => ['required', 'in:public,private'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->all()], 422);
        }

        $path = (string) $request->input('path');

        if (! $this->access->canToggleVisibility($path, $this->currentUser())) {
            return $this->forbidden();
        }

        try {
            $media = $this->commands->updateVisibility(
                $path,
                (string) $request->input('visibility'),
                $this->currentUser(),
            );
        } catch (Throwable $exception) {
            return response()->json(['errors' => [$exception->getMessage()]], 422);
        }

        return response()->json([
            'path' => $media->path,
            'visibility' => $media->visibility,
        ]);
    }

    public function readContent(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'path' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->all()], 422);
        }

        $path = (string) $request->query('path', '');

        if (! $this->access->canView($path, $this->currentUser())) {
            return $this->forbidden();
        }

        try {
            $payload = $this->commands->readContent($path);
        } catch (Throwable $exception) {
            return response()->json(['errors' => [$exception->getMessage()]], 422);
        }

        return response()->json([
            'path' => $path,
            'extension' => strtolower(pathinfo($path, PATHINFO_EXTENSION)),
            ...$payload,
        ]);
    }

    public function saveContent(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'path' => ['required', 'string'],
            'content' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->all()], 422);
        }

        $path = (string) $request->input('path');

        if (! $this->access->canManage($path, $this->currentUser())) {
            return $this->forbidden();
        }

        try {
            $media = $this->commands->saveContent(
                $path,
                (string) $request->input('content'),
                $this->currentUser(),
            );
        } catch (Throwable $exception) {
            return response()->json(['errors' => [$exception->getMessage()]], 422);
        }

        return response()->json([
            'path' => $media->path,
            'size' => $media->size,
            'modified' => $media->updated_at?->getTimestamp(),
        ]);
    }

    public function replaceItem(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'path' => ['required', 'string'],
            'action' => ['required', 'in:replace,copy'],
            'file' => ['required', 'file', 'max:'.(int) config('file-manager.max_upload_kb', 51200)],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->all()], 422);
        }

        $path = (string) $request->input('path');

        if (! $this->access->canManage($path, $this->currentUser())) {
            return $this->forbidden();
        }

        try {
            $media = $this->commands->replace(
                $path,
                $request->file('file'),
                (string) $request->input('action'),
                $this->currentUser(),
            );
        } catch (Throwable $exception) {
            return response()->json(['errors' => [$exception->getMessage()]], 422);
        }

        return response()->json([
            'path' => $media->path,
            'url' => $this->disks->url($media->path, $media->visibility),
            'action' => (string) $request->input('action'),
        ]);
    }

    public function touchRecent(Request $request): JsonResponse
    {
        $user = $this->currentUser();

        if ($user && $request->filled('path')) {
            $path = (string) $request->input('path');

            if (! $this->access->canView($path, $user)) {
                return $this->forbidden();
            }

            $this->activities->touchRecent($path, $user);
        }

        return response()->json(['ok' => true]);
    }

    public function diskUsage(Request $request): JsonResponse
    {
        $user = $this->currentUser();
        $usage = $this->storage->diskUsage($user);
        $largest = collect($usage['largest'])
            ->map(function (array $file) use ($user): array {
                $file['can_manage'] = $this->access->canManage($file['path'], $user);

                return $file;
            });

        return response()->json([
            'total' => $usage['total'],
            'types' => $usage['types'],
            'largest' => $largest,
        ]);
    }

    public function compressItems(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'paths' => ['required', 'array', 'min:1'],
            'paths.*' => ['required', 'string'],
            'folder' => ['nullable', 'string', 'max:255'],
            'name' => ['nullable', 'string', 'max:200'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->all()], 422);
        }

        $user = $this->currentUser();

        foreach ($request->input('paths', []) as $path) {
            if (! $this->access->canView($this->storage->normalizePath((string) $path), $user)) {
                return $this->forbidden();
            }
        }

        try {
            $media = $this->commands->compress(
                $request->input('paths', []),
                (string) $request->input('folder', ''),
                $request->input('name'),
                $user,
            );
        } catch (Throwable $exception) {
            return response()->json(['errors' => [$exception->getMessage()]], 422);
        }

        return response()->json([
            'path' => $media->path,
            'url' => $this->disks->url($media->path, $media->visibility),
        ]);
    }

    public function usage(Request $request): JsonResponse
    {
        $path = (string) $request->query('path', '');

        if ($path !== '' && ! $this->access->canView($this->storage->normalizePath($path), $this->currentUser())) {
            return $this->forbidden();
        }

        return response()->json([
            'usages' => $path === '' ? [] : $this->references->findUsages($path),
        ]);
    }

    public function restoreTrash(string $id): RedirectResponse
    {
        $trash = FileManagerFile::query()->where('is_trashed', true)->findOrFail($id);

        if (! $this->access->canManage($trash->path, $this->currentUser())) {
            abort(403);
        }

        try {
            $this->trashService->restore($trash, $this->currentUser());
        } catch (Throwable $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route(config('file-manager.route_name', 'admin.file-manager').'.index', ['mode' => 'trash'])
            ->with('success', 'File berhasil direstore.');
    }

    public function purgeTrash(string $id): RedirectResponse
    {
        $trash = FileManagerFile::query()->where('is_trashed', true)->findOrFail($id);

        if (! $this->access->canManage($trash->path, $this->currentUser())) {
            abort(403);
        }

        $this->trashService->purge($trash, $this->currentUser());

        return redirect()
            ->route(config('file-manager.route_name', 'admin.file-manager').'.index', ['mode' => 'trash'])
            ->with('success', 'File dihapus permanen.');
    }

    public function preview(Request $request): StreamedResponse
    {
        $path = $this->storage->normalizePath((string) $request->query('path', ''));

        if (! $this->access->canView($path, $this->currentUser())) {
            abort(403);
        }

        $disk = $this->disks->diskForPath($path);

        if (! $disk->exists($path)) {
            abort(404);
        }

        return $disk->response($path, basename($path), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function forbidden(): JsonResponse
    {
        return response()->json(['errors' => ['Anda tidak memiliki akses ke file ini.']], 403);
    }

    private function currentUser(): ?Authenticatable
    {
        $user = Auth::user();

        return $user instanceof Authenticatable ? $user : null;
    }
}
