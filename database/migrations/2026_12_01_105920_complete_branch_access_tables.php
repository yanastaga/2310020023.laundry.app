<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->text('address')->nullable();
            $table->string('timezone', 60)->default('Asia/Makassar');
            $table->boolean('is_active')->default(true);
        });

        Schema::table('roles', function (Blueprint $table) {
            $table->string('name', 80)->unique();
            $table->string('description', 255)->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->constrained('roles')->nullOnDelete();
            $table->boolean('is_active')->default(true);
        });

        Schema::table('user_branches', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_default')->default(false);
            $table->unique(['user_id', 'branch_id']);
        });
    }

    public function down(): void
    {
        Schema::table('user_branches', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['branch_id']);
            $table->dropUnique(['user_id', 'branch_id']);
            $table->dropColumn(['user_id', 'branch_id', 'is_default']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_id');
            $table->dropColumn('is_active');
        });

        Schema::table('roles', function (Blueprint $table) {
            $table->dropUnique(['name']);
            $table->dropColumn(['name', 'description']);
        });

        Schema::table('branches', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn(['code', 'name', 'phone', 'email', 'address', 'timezone', 'is_active']);
        });
    }
};
