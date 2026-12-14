<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fish_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->nullable()->constrained('owners');
            $table->string('name_si', 100)->nullable();
            $table->string('name_en', 100)->nullable();
            $table->smallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('fish_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('owners');
            $table->foreignId('fish_type_id')->constrained('fish_types');
            $table->date('price_date');
            $table->decimal('price_per_kg', 10, 2);
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->unique(['owner_id', 'fish_type_id', 'price_date'], 'uq_fish_prices_day');
        });

        Schema::create('trip_catch_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained('trips')->cascadeOnDelete();
            $table->foreignId('fish_type_id')->constrained('fish_types');
            $table->date('price_date');
            $table->decimal('weight_kg', 10, 3);
            $table->decimal('price_per_kg', 10, 2);
            $table->boolean('price_overridden')->default(false);
            $table->decimal('line_total', 14, 2)->storedAs('ROUND(weight_kg * price_per_kg, 2)');
            $table->string('notes', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->nullable()->constrained('owners');
            $table->string('code', 30);
            $table->string('name_si', 100)->nullable();
            $table->string('name_en', 100)->nullable();
            $table->smallInteger('sort_order')->default(0);
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['owner_id', 'code'], 'uq_expense_categories_code');
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('owners');
            $table->foreignId('boat_id')->constrained('boats');
            $table->foreignId('trip_id')->nullable()->constrained('trips');
            $table->foreignId('category_id')->constrained('expense_categories');
            $table->decimal('amount', 14, 2);
            $table->decimal('quantity', 10, 3)->nullable();
            $table->string('unit', 20)->nullable();
            $table->date('expense_date');
            $table->string('vendor', 150)->nullable();
            $table->string('description', 255)->nullable();
            $table->string('no_bill_reason', 255)->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        Schema::create('expense_bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_id')->constrained('expenses')->cascadeOnDelete();
            $table->foreignId('file_id')->unique('uq_expense_bills_file')->constrained('files');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_bills');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('expense_categories');
        Schema::dropIfExists('trip_catch_lines');
        Schema::dropIfExists('fish_prices');
        Schema::dropIfExists('fish_types');
    }
};
