<?php

use Ganadev\FileManager\Http\Controllers\FileManagerController;
use Illuminate\Support\Facades\Route;

Route::middleware(config('file-manager.middleware', ['web', 'auth']))
    ->prefix(config('file-manager.route_prefix', 'admin/file-manager'))
    ->name(config('file-manager.route_name', 'admin.file-manager').'.')
    ->group(function () {
        Route::get('/', [FileManagerController::class, 'index'])->name('index');
        Route::get('browse', [FileManagerController::class, 'browse'])->name('browse');
        Route::post('upload', [FileManagerController::class, 'upload'])->name('upload');
        Route::post('folders', [FileManagerController::class, 'createFolder'])->name('folders.store');
        Route::post('items/copy', [FileManagerController::class, 'copy'])->name('items.copy');
        Route::post('items/compress', [FileManagerController::class, 'compress'])->name('items.compress');
        Route::post('items/favorite', [FileManagerController::class, 'toggleFavorite'])->name('items.favorite');
        Route::post('items/recent', [FileManagerController::class, 'touchRecent'])->name('items.recent');
        Route::get('items/download', [FileManagerController::class, 'download'])->name('items.download');
        Route::get('items/preview', [FileManagerController::class, 'preview'])->name('items.preview');
        Route::get('items/content', [FileManagerController::class, 'readContent'])->name('items.content');
        Route::delete('items', [FileManagerController::class, 'deleteItems'])->name('items.delete');
        Route::patch('items/rename', [FileManagerController::class, 'rename'])->name('items.rename');
        Route::patch('items/move', [FileManagerController::class, 'move'])->name('items.move');
        Route::patch('items/visibility', [FileManagerController::class, 'updateVisibility'])->name('items.visibility');
        Route::post('items/content', [FileManagerController::class, 'saveContent'])->name('items.content.save');
        Route::post('items/replace', [FileManagerController::class, 'replaceItem'])->name('items.replace');
        Route::post('trash/{id}/restore', [FileManagerController::class, 'restore'])->name('trash.restore');
        Route::delete('trash/{id}', [FileManagerController::class, 'purge'])->name('trash.purge');
        Route::get('disk-usage', [FileManagerController::class, 'diskUsage'])->name('disk-usage');
        Route::get('usage', [FileManagerController::class, 'usage'])->name('usage');

        Route::middleware(config('file-manager.super_admin_middleware', []))->group(function () {
            Route::delete('folders', [FileManagerController::class, 'deleteFolder'])->name('folders.delete');
        });
    });
