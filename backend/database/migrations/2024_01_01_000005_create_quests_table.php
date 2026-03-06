<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('direction_id')->constrained();
            $table->foreignId('circle_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('description');
            $table->string('tip')->nullable();
            $table->enum('type', ['DAILY', 'WEEKLY', 'CHALLENGE'])->default('DAILY');
            $table->enum('difficulty', ['EASY', 'MEDIUM', 'HARD', 'EPIC'])->default('EASY');
            $table->enum('proof_type', ['CHECKBOX', 'PHOTO', 'TEXT_REPORT', 'TIMER']);
            $table->json('aspect_rewards'); // [{aspect, xp, coins}]
            $table->timestamp('deadline')->nullable();
            $table->enum('status', ['QUEUED', 'ACTIVE', 'COMPLETED', 'FAILED'])->default('QUEUED');
            $table->boolean('is_ai_generated')->default(true);
            $table->json('proof_data')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quests');
    }
};
