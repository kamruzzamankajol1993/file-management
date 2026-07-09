<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('college_years', function (Blueprint $table) {
            if (!Schema::hasColumn('college_years', 'description')) {
                $table->text('description')->nullable()->after('name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('college_years', function (Blueprint $table) {
            if (Schema::hasColumn('college_years', 'description')) {
                $table->dropColumn('description');
            }
        });
    }
};
