<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('method', ['cash', 'gcash']);
            $table->decimal('amount', 12, 2);
            $table->decimal('amount_tendered', 12, 2);
            $table->decimal('change_amount', 12, 2)->default(0);
            $table->string('reference_number')->nullable();
            $table->string('receipt_number')->unique();
            $table->dateTime('paid_at');
            $table->string('submission_token', 64)->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
