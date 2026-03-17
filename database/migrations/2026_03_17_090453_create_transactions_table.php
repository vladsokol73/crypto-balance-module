<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('currency', 10);
            $table->decimal('amount', 18, 8);
            $table->enum('type', ['deposit', 'withdraw', 'fee']);
            $table->enum('status', ['pending', 'confirmed', 'failed'])->default('pending');
            $table->string('tx_hash')->nullable();
            $table->timestamps();

            // индексы для ускорения выборок
            $table->index(['user_id', 'currency']);
            $table->index('status');

            // идемпотентность по tx_hash
            $table->unique('tx_hash');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
