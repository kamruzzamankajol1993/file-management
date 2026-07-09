<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('users') || !Schema::hasColumn('users', 'max_file_upload_capacity_mb')) {
            return;
        }

        // Earlier seed data saved 100 MB on the default Super Admin. That makes the
        // File Management storage card show 100 MB even when General Settings is 500 MB.
        // Clear only the known seeded default so the module falls back to General Settings.
        DB::table('users')
            ->where('email', 'admin@pioneerdental.edu')
            ->where('max_file_upload_capacity_mb', 100)
            ->update(['max_file_upload_capacity_mb' => null]);
    }

    public function down(): void
    {
        // Intentionally no rollback. Restoring the old seeded 100 MB would reintroduce
        // the wrong capacity display. User-wise capacity can still be set from the UI.
    }
};
