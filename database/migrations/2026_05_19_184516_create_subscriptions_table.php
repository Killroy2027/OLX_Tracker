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
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained('listings')->cascadeOnDelete();
            $table->string('email');
            $table->string('confirm_token')->nullable()->index();
            $table->boolean('is_confirmed')->default(false);
            $table->string('unsubscribe_token')->index();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();

            $table->unique(['listing_id', 'email']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
