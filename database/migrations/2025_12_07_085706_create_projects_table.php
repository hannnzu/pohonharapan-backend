<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('short_description');
            $table->json('body')->nullable(); // Karena di model di-cast sebagai array
            $table->string('location');
            $table->integer('target_trees');
            $table->decimal('cost_per_tree', 15, 2); // Menggunakan decimal untuk uang
            $table->string('partner_name');
            $table->string('status')->default('pending'); // active, pending, completed
            $table->softDeletes(); // Untuk fitur hapus sementara (Soft Delete)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
