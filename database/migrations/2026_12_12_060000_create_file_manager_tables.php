<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the complete File Manager schema.
     *
     * The guard keeps existing installations safe: if the tables were created
     * by an older version of this package, this migration does nothing.
     */
    public function up(): void
    {
        if (Schema::hasTable('file_manager_files')) {
            return;
        }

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
            $table->string('visibility', 20)->default('public');
            $table->string('disk', 20)->default('public');
            $table->boolean('is_trashed')->default(false);
            $table->timestamp('trashed_at')->nullable();
            $table->foreignUlid('deleted_by')->nullable()->references('id')->on('users')->nullOnDelete();
            $table->string('trash_path')->nullable();
            $table->string('thumb_path')->nullable();
            $table->string('trash_thumb_path')->nullable();
            $table->foreignUlid('uploaded_by')->nullable()->references('id')->on('users')->nullOnDelete();
            $table->timestamps();

            $table->index('folder');
            $table->index('visibility');
            $table->index('disk');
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
    }

    public function down(): void
    {
        Schema::dropIfExists('file_manager_activities');
        Schema::dropIfExists('file_manager_files');
    }
};
