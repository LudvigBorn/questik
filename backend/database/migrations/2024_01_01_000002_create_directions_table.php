<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('directions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('icon')->default('star');
            $table->text('description')->nullable();
            $table->string('category'); // physical, mental, creative, social, professional
            $table->boolean('is_custom')->default(false);
            // aspect weights (sum = 100)
            $table->unsignedTinyInteger('w_mind')->default(0);
            $table->unsignedTinyInteger('w_body')->default(0);
            $table->unsignedTinyInteger('w_charisma')->default(0);
            $table->unsignedTinyInteger('w_will')->default(0);
            $table->unsignedTinyInteger('w_prosperity')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('directions');
    }
};
