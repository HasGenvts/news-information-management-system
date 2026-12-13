<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->string('nickname', 40);
            $table->string('email', 120)->nullable();
            $table->text('content');
            $table->boolean('is_approved')->default(false);
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index(['article_id', 'is_approved']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comments');
    }
};