<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('email');
            $table->string('photo')->nullable()->after('phone');
            $table->foreignId('designation_id')->nullable()->after('photo')->constrained('designations')->nullOnDelete();
            $table->string('user_type')->default('admin')->after('designation_id')->index();
            $table->enum('status', ['active', 'inactive'])->default('active')->after('user_type');
            $table->unsignedInteger('max_file_upload_capacity_mb')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('designation_id');
            $table->dropColumn(['phone', 'photo', 'user_type', 'status', 'max_file_upload_capacity_mb']);
        });
    }
};
