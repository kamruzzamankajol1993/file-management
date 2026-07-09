<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'total_uploaded_file_size_kb')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('total_uploaded_file_size_kb')->default(0)->after('max_file_upload_capacity_mb');
            });
        }

        if (Schema::hasTable('academic_files') && Schema::hasColumn('academic_files', 'uploaded_by') && Schema::hasColumn('academic_files', 'file_size_kb')) {
            DB::table('users')->orderBy('id')->chunkById(100, function ($users) {
                foreach ($users as $user) {
                    $totalKb = (int) DB::table('academic_files')
                        ->where('uploaded_by', $user->id)
                        ->sum('file_size_kb');

                    DB::table('users')
                        ->where('id', $user->id)
                        ->update(['total_uploaded_file_size_kb' => $totalKb]);
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'total_uploaded_file_size_kb')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('total_uploaded_file_size_kb');
            });
        }
    }
};
