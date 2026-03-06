<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vow_checkins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vow_id')->constrained()->cascadeOnDelete();
            $table->date('scheduled_date');
            $table->timestamp('completed_at')->nullable();
            $table->boolean('within_window')->default(true);
            $table->unsignedSmallInteger('coins_earned')->default(0);
            $table->timestamps();

            $table->unique(['vow_id', 'scheduled_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vow_checkins');
    }
};
