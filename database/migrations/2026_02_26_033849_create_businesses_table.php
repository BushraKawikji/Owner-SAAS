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

            // Google Places
            $table->string('google_places_id')->nullable()->unique();
            $table->string('name_en')->nullable();
            $table->string('name_ar')->nullable();
            $table->string('country_en')->nullable();
            $table->string('country_ar')->nullable();
            $table->string('city_en')->nullable();
            $table->string('city_ar')->nullable();
            $table->text('address_en')->nullable();
            $table->text('address_ar')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('phone_number', 30)->nullable();
            $table->string('website_url')->nullable();
            $table->decimal('average_rating', 3, 2)->nullable();
            $table->unsignedInteger('ratings_count')->default(0);
            $table->json('opening_hours')->nullable();
            $table->string('operational_status', 50)->nullable();
            $table->string('primary_category_en')->nullable();
            $table->string('primary_category_ar')->nullable();
            $table->string('secondary_category_en')->nullable();
            $table->string('secondary_category_ar')->nullable();
            $table->json('attributes_en')->nullable();
            $table->json('attributes_ar')->nullable();

            // HungerStation
            $table->string('hs_en_link')->nullable();
            $table->string('hs_ar_link')->nullable();

            // Branding / AI-generated content
            $table->string('logo')->nullable();
            $table->string('hero_img')->nullable();
            $table->string('authority_headline_en')->nullable();
            $table->string('authority_headline_ar')->nullable();
            $table->string('emotional_sentence_en')->nullable();
            $table->string('emotional_sentence_ar')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('businesses');
    }
};
