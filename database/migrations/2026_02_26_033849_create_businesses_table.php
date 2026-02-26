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
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->string('google_place_id')->unique();
            $table->string('name');
            $table->string('country')->nullable();
            $table->string('phone_number')->nullable();
            $table->string('website_url')->nullable();
            $table->decimal('average_rating', 3, 2)->nullable();
            $table->integer('total_ratings')->nullable();
            $table->string('operational_status')->nullable();
            $table->json('opening_hours')->nullable();
            $table->json('categories')->nullable();
            $table->json('raw_place_details')->nullable();
            $table->timestamp('retrieved_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('businesses');
    }
};
