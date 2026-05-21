<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('olx_id')->unique();
            $table->string('url', 500);
            $table->string('title', 300)->nullable();
            $table->text('description')->nullable();
            $table->string('condition')->nullable();
            $table->string('location')->nullable();
            $table->string('category')->nullable();
            $table->integer('current_price')->nullable();
            $table->string('currency', 5)->default('UAH');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'last_checked_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('listings');
    }
};
