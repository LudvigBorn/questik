<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('direction_id')->constrained();
            $table->string('title');
            $table->unsignedSmallInteger('target_days'); // 14, 28, 56, 84
            $table->unsignedSmallInteger('progress')->default(0);
            $table->time('window_start');
            $table->time('window_end');
            $table->time('reminder_at')->nullable();
            $table->unsignedTinyInteger('consecutive_misses')->default(0);
            $table->enum('status', ['ACTIVE', 'WARNING', 'GRACE', 'DECLINING', 'COMPLETED', 'ABANDONED'])
                ->default('ACTIVE');
            $table->unsignedSmallInteger('daily_bonus_coins')->default(5);
            $table->date('start_date');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vows');
    }
};
