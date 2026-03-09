<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('author_name')->nullable();
            $table->text('review_text')->nullable();
            $table->tinyInteger('rating')->unsigned()->nullable();
            $table->string('reviewer_image_path')->nullable()->comment('Local path to downloaded reviewer avatar');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
