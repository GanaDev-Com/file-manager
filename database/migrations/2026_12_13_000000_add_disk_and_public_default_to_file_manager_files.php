<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('file_manager_files', function (Blueprint $table) {
            $table->string('disk', 20)->default('public')->after('visibility');
            $table->index('disk');
            $table->string('visibility', 20)->default('public')->change();
        });

        DB::table('file_manager_files')->update([
            'visibility' => 'public',
            'disk' => 'public',
        ]);
    }

    public function down(): void
    {
        Schema::table('file_manager_files', function (Blueprint $table) {
            $table->dropIndex(['disk']);
            $table->dropColumn('disk');
            $table->string('visibility', 20)->default('private')->change();
        });
    }
};
