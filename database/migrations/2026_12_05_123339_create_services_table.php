<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')
                ->constrained('service_categories')
                ->restrictOnDelete();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('unit', 30);
            $table->decimal('base_price', 12, 2)->unsigned();
            $table->decimal('minimum_quantity', 8, 2)->unsigned()->default(1);
            $table->decimal('quantity_step', 8, 2)->unsigned()->default(1);
            $table->unsignedSmallInteger('estimated_hours')->default(24);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
