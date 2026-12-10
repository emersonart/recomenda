<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collector_id')->constrained()->cascadeOnDelete();
            $table->foreignId('attendant_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('score');
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->index(['collector_id', 'created_at']);
            $table->index(['attendant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('responses');
    }
};
