<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('circle_quests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('circle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('direction_id')->constrained();
            $table->json('generated_from_users'); // userId[]
            $table->string('title');
            $table->text('description');
            $table->string('tip')->nullable();
            $table->enum('difficulty', ['EASY', 'MEDIUM', 'HARD', 'EPIC'])->default('EASY');
            $table->enum('type', ['PARALLEL', 'COLLECTIVE'])->default('PARALLEL');
            $table->enum('proof_type', ['CHECKBOX', 'PHOTO', 'TEXT_REPORT', 'TIMER']);
            $table->json('aspect_rewards');
            $table->json('participants')->default('[]');  // userId[] — who joined
            $table->json('completions')->default('[]');   // userId[] — who completed
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index(['circle_id', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('circle_quests');
    }
};
