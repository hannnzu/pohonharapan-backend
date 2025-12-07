<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null'); // Jika user terdaftar
            $table->string('donor_name');
            $table->string('donor_email');
            $table->decimal('amount', 15, 2);
            $table->integer('tree_quantity');
            $table->string('status')->default('pending'); // pending, paid, rejected
            $table->string('payment_token')->nullable();
            $table->string('payment_method')->nullable();
            $table->string('payment_proof')->nullable(); // Path file gambar
            $table->text('admin_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donations');
    }
};
