<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_aspects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('aspect', ['mind', 'body', 'charisma', 'will', 'prosperity']);
            $table->unsignedSmallInteger('level')->default(1);
            $table->unsignedInteger('xp')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'aspect']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_aspects');
    }
};
