<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Guests now confirm their email before the form opens, so the per-issue verification table is no longer used. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('guest_verifications');
    }

    public function down(): void
    {
        Schema::create('guest_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('issue_id')->constrained()->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });
    }
};
