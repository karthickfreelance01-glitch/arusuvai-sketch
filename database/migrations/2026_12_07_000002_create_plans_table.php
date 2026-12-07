<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();          // used in URLs: book-now?plan=three
            $table->string('name', 60);
            $table->string('subtitle', 80)->nullable();
            $table->unsignedTinyInteger('meals');          // meals per day: 1, 2 or 3
            $table->unsignedInteger('price_with_sunday');  // AED / month, Mon–Sun
            $table->unsignedInteger('price_without_sunday'); // AED / month, Mon–Sat
            $table->unsignedInteger('early_stop');         // AED per used day
            $table->string('badge', 30)->nullable();
            $table->string('icon', 8)->nullable();
            $table->string('color', 20)->default('leaf');
            $table->json('perks')->nullable();
            $table->boolean('featured')->default(false);
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
