<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->json('name');
            $table->string('image', 1000)->nullable();
            $table->boolean('available')->default(true);
            $table->unsignedInteger('position')->default(0)->index();
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->json('name');
            $table->string('image', 1000)->nullable();
            $table->boolean('available')->default(true);
            $table->boolean('featured')->default(false);
            $table->unsignedInteger('position')->default(0)->index();
            $table->timestamps();
        });

        Schema::create('seasons', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->json('name');
            $table->string('icon')->default('star');
            $table->boolean('active')->default(false);
            $table->unsignedInteger('position')->default(0)->index();
            $table->timestamps();
        });

        // الموسم بينحط على صنف أو على قسم كامل
        Schema::create('seasonables', function (Blueprint $table) {
            $table->foreignId('season_id')->constrained()->cascadeOnDelete();
            $table->morphs('seasonable');
            $table->primary(['season_id', 'seasonable_id', 'seasonable_type']);
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->text('text');
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->json('value');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['settings', 'reviews', 'seasonables', 'seasons', 'products', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
