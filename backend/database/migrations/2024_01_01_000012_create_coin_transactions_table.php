<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coin_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->integer('amount'); // positive = earned, negative = spent
            $table->enum('type', ['QUEST', 'VOW_DAILY', 'VOW_COMPLETE', 'ACHIEVEMENT', 'LOGIN', 'SHOP', 'CIRCLE_GOAL']);
            $table->string('source_type')->nullable(); // morph-like: 'quest', 'vow', 'achievement'
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('description');
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coin_transactions');
    }
};
