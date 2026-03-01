<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('business_type_id')->nullable()->constrained('business_types')->nullOnDelete();

            $table->string('google_place_id', 255)->unique();
            $table->string('business_name', 255);
            $table->string('country', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->text('formatted_address')->nullable();
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->string('phone_number', 50)->nullable();
            $table->text('website_url')->nullable();
            $table->decimal('google_rating', 3, 1)->nullable();
            $table->unsignedInteger('total_ratings')->default(0);
            $table->string('operational_status', 50)->nullable();
            $table->string('primary_category', 100)->nullable();
            $table->json('secondary_categories')->nullable();
            $table->json('opening_hours')->nullable();

            $table->text('hs_page_url')->nullable();
            $table->enum('hs_lookup_status', ['found', 'not_found'])->nullable();

            $table->text('logo_url')->nullable();
            $table->enum('logo_source', ['scraped', 'ai_generated'])->nullable();
            $table->text('hero_image_url')->nullable();

            $table->string('authority_headline', 255)->nullable();
            $table->text('emotional_sentence')->nullable();
            $table->enum('emotional_sentence_source', ['website_story', 'ai_quality_fallback'])->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('businesses');
    }
};
