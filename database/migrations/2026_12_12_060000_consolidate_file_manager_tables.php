<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('file_manager_files', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('path')->unique();
            $table->string('name');
            $table->string('folder');
            $table->string('extension', 20);
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('visibility', 20)->default('private');
            $table->boolean('is_trashed')->default(false);
            $table->timestamp('trashed_at')->nullable();
            $table->foreignUlid('deleted_by')->nullable()->references('id')->on('users')->nullOnDelete();
            $table->string('trash_path')->nullable();
            $table->foreignUlid('uploaded_by')->nullable()->references('id')->on('users')->nullOnDelete();
            $table->timestamps();

            $table->index('folder');
            $table->index('visibility');
            $table->index(['is_trashed', 'trashed_at']);
        });

        Schema::create('file_manager_activities', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('type', 20);
            $table->foreignUlid('user_id')->nullable()->references('id')->on('users')->nullOnDelete();
            $table->foreignUlid('file_id')->nullable()->references('id')->on('file_manager_files')->nullOnDelete();
            $table->string('path');
            $table->string('target_path')->nullable();
            $table->string('action', 20)->nullable();
            $table->string('status', 20)->nullable();
            $table->text('message')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'type']);
            $table->index(['type', 'created_at']);
            $table->index('path');
        });

        $this->migrateFiles();
        $this->migrateTrash();
        $this->migrateAudit();
        $this->migrateConversions();

        Schema::dropIfExists('file_audit_logs');
        Schema::dropIfExists('file_trash');
        Schema::dropIfExists('media_conversions');
        Schema::dropIfExists('media_files');
    }

    public function down(): void
    {
        Schema::dropIfExists('file_manager_activities');
        Schema::dropIfExists('file_manager_files');

        Schema::create('media_files', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('path')->unique();
            $table->string('name');
            $table->string('folder');
            $table->string('extension', 20);
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->foreignUlid('uploaded_by')->nullable()->references('id')->on('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('file_trash', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('original_path');
            $table->string('trash_path');
            $table->string('original_thumb_path')->nullable();
            $table->string('trash_thumb_path')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->string('mime_type')->nullable();
            $table->foreignUlid('deleted_by')->nullable()->references('id')->on('users')->nullOnDelete();
            $table->timestamp('restored_at')->nullable();
            $table->timestamps();
        });

        Schema::create('file_audit_logs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->nullable()->references('id')->on('users')->nullOnDelete();
            $table->string('action', 20);
            $table->string('path');
            $table->string('status', 20);
            $table->text('message')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('media_conversions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('old_path')->unique();
            $table->string('new_path');
            $table->string('status', 20)->default('converted');
            $table->unsignedBigInteger('original_size')->default(0);
            $table->unsignedBigInteger('new_size')->default(0);
            $table->text('message')->nullable();
            $table->timestamp('converted_at')->nullable();
            $table->timestamps();
        });
    }

    private function migrateFiles(): void
    {
        $now = now();
        $rows = Schema::hasTable('media_files') ? DB::table('media_files')->get() : collect();

        foreach ($rows as $row) {
            DB::table('file_manager_files')->updateOrInsert(
                ['path' => $row->path],
                [
                    'id' => $row->id ?: (string) Str::ulid(),
                    'name' => $row->name,
                    'folder' => $row->folder,
                    'extension' => $row->extension,
                    'mime_type' => $row->mime_type,
                    'size' => $row->size,
                    'width' => $row->width,
                    'height' => $row->height,
                    'visibility' => $this->visibilityFor($row->extension),
                    'is_trashed' => false,
                    'uploaded_by' => $row->uploaded_by,
                    'created_at' => $row->created_at ?? $now,
                    'updated_at' => $row->updated_at ?? $now,
                ],
            );
        }

        // Include existing files that were never recorded in media_files.
        foreach (Storage::disk(config('file-manager.disk', 'public'))->allFiles(config('file-manager.root', 'files/shares')) as $path) {
            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

            if (! in_array($extension, config('file-manager.allowed_extensions', []), true)) {
                continue;
            }

            if (DB::table('file_manager_files')->where('path', $path)->exists()) {
                continue;
            }

            $disk = Storage::disk(config('file-manager.disk', 'public'));

            DB::table('file_manager_files')->insert([
                'id' => (string) Str::ulid(),
                'path' => $path,
                'name' => basename($path),
                'folder' => dirname($path),
                'extension' => $extension,
                'mime_type' => $disk->mimeType($path),
                'size' => $disk->size($path),
                'visibility' => $this->visibilityFor($extension),
                'is_trashed' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    private function migrateTrash(): void
    {
        if (! Schema::hasTable('file_trash')) {
            return;
        }

        foreach (DB::table('file_trash')->get() as $row) {
            $file = DB::table('file_manager_files')->where('path', $row->original_path)->first();

            if (! $file) {
                DB::table('file_manager_files')->insert([
                    'id' => (string) Str::ulid(),
                    'path' => $row->original_path,
                    'name' => basename($row->original_path),
                    'folder' => dirname($row->original_path),
                    'extension' => strtolower(pathinfo($row->original_path, PATHINFO_EXTENSION)),
                    'mime_type' => $row->mime_type,
                    'size' => $row->size,
                    'visibility' => $this->visibilityFor(pathinfo($row->original_path, PATHINFO_EXTENSION)),
                    'is_trashed' => true,
                    'trashed_at' => $row->created_at,
                    'deleted_by' => $row->deleted_by,
                    'trash_path' => $row->trash_path,
                    'created_at' => $row->created_at,
                    'updated_at' => $row->updated_at,
                ]);

                continue;
            }

            DB::table('file_manager_files')->where('id', $file->id)->update([
                'is_trashed' => true,
                'trashed_at' => $row->created_at,
                'deleted_by' => $row->deleted_by,
                'trash_path' => $row->trash_path,
            ]);
        }
    }

    private function migrateAudit(): void
    {
        if (! Schema::hasTable('file_audit_logs')) {
            return;
        }

        foreach (DB::table('file_audit_logs')->get() as $row) {
            $file = DB::table('file_manager_files')->where('path', $row->path)->first();

            DB::table('file_manager_activities')->insert([
                'id' => (string) Str::ulid(),
                'type' => 'audit',
                'user_id' => $row->user_id,
                'file_id' => $file->id ?? null,
                'path' => $row->path,
                'action' => $row->action,
                'status' => $row->status,
                'message' => $row->message,
                'ip_address' => $row->ip_address,
                'created_at' => $row->created_at,
                'updated_at' => $row->updated_at,
            ]);
        }
    }

    private function migrateConversions(): void
    {
        if (! Schema::hasTable('media_conversions')) {
            return;
        }

        foreach (DB::table('media_conversions')->get() as $row) {
            $file = DB::table('file_manager_files')->where('path', $row->new_path)->first();

            DB::table('file_manager_activities')->insert([
                'id' => (string) Str::ulid(),
                'type' => 'conversion',
                'file_id' => $file->id ?? null,
                'path' => $row->old_path,
                'target_path' => $row->new_path,
                'status' => $row->status,
                'message' => $row->message,
                'created_at' => $row->converted_at ?? $row->created_at,
                'updated_at' => $row->updated_at,
            ]);
        }
    }

    private function visibilityFor(string $extension): string
    {
        return in_array(strtolower($extension), config('file-manager.image_extensions', []), true)
            ? 'public'
            : 'private';
    }
};
