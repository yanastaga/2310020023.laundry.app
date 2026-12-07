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
        Schema::table('service_categories', function (Blueprint $table) {
            $table->text('description')->nullable()->change();
            $table->unsignedSmallInteger('sort_order')->default(0)->after('description');
        });

        Schema::table('services', function (Blueprint $table) {
            $table->string('code', 40)->change();
            $table->string('unit', 20)->change();
            $table->unsignedBigInteger('base_price')->default(0)->change();
            $table->decimal('minimum_quantity', 12, 3)->default(0)->change();
            $table->decimal('quantity_step', 12, 3)->default(1)->change();
            $table->index(['category_id', 'is_active'], 'services_category_active_index');
        });

        Schema::table('branch_service_prices', function (Blueprint $table) {
            $table->unsignedBigInteger('price')->change();
            $table->dateTime('effective_from')->change();
            $table->dateTime('effective_until')->nullable()->change();
        });

        Schema::table('payment_methods', function (Blueprint $table) {
            $table->string('name', 80)->change();
            $table->unsignedSmallInteger('sort_order')->default(0)->after('type');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->string('type', 20)->default('umum')->change();
            $table->string('email', 150)->nullable()->after('phone');
            $table->boolean('is_active')->default(true)->after('notes');
            $table->index(['type', 'is_active'], 'customers_type_active_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex('customers_type_active_index');
            $table->dropColumn(['email', 'is_active']);
            $table->string('type', 30)->default('regular')->change();
        });

        Schema::table('payment_methods', function (Blueprint $table) {
            $table->dropColumn('sort_order');
            $table->string('name', 100)->change();
        });

        Schema::table('branch_service_prices', function (Blueprint $table) {
            $table->decimal('price', 12, 2)->unsigned()->change();
            $table->date('effective_from')->change();
            $table->date('effective_until')->nullable()->change();
        });

        Schema::table('services', function (Blueprint $table) {
            $table->dropIndex('services_category_active_index');
            $table->decimal('base_price', 12, 2)->unsigned()->change();
            $table->decimal('minimum_quantity', 8, 2)->unsigned()->default(1)->change();
            $table->decimal('quantity_step', 8, 2)->unsigned()->default(1)->change();
            $table->string('code', 30)->change();
            $table->string('unit', 30)->change();
        });

        Schema::table('service_categories', function (Blueprint $table) {
            $table->dropColumn('sort_order');
            $table->string('description')->nullable()->change();
        });
    }
};
