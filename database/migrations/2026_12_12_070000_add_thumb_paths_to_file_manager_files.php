<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('file_manager_files', function (Blueprint $table) {
            $table->string('thumb_path')->nullable()->after('trash_path');
            $table->string('trash_thumb_path')->nullable()->after('thumb_path');
        });
    }

    public function down(): void
    {
        Schema::table('file_manager_files', function (Blueprint $table) {
            $table->dropColumn(['thumb_path', 'trash_thumb_path']);
        });
    }
};
