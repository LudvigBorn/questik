<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weekly_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('circle_id')->constrained()->cascadeOnDelete();
            $table->date('week_start');
            $table->unsignedTinyInteger('target_count')->default(20);
            $table->unsignedSmallInteger('completed_count')->default(0);
            $table->unsignedSmallInteger('bonus_coins')->default(150);
            $table->enum('status', ['IN_PROGRESS', 'COMPLETED', 'FAILED'])->default('IN_PROGRESS');
            $table->timestamps();

            $table->unique(['circle_id', 'week_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weekly_goals');
    }
};
