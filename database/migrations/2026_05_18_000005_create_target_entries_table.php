<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('target_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('target_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['add', 'remove']);
            $table->integer('amount');
            $table->string('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('target_entries');
    }
};
