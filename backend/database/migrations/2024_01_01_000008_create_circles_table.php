<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('circles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('invite_code', 8)->unique();
            $table->unsignedTinyInteger('max_members')->default(8);
            $table->unsignedTinyInteger('weekly_goal')->default(20);
            $table->timestamps();
        });

        Schema::create('circle_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('circle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('role', ['LEADER', 'MEMBER'])->default('MEMBER');
            $table->unsignedSmallInteger('weekly_score')->default(0);
            $table->timestamp('last_active_at')->nullable();
            $table->timestamps();

            $table->unique(['circle_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('circle_members');
        Schema::dropIfExists('circles');
    }
};
