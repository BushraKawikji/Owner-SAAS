<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('brand_colors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->unique()->constrained('businesses')->cascadeOnDelete();
            $table->string('primary_color', 7)->nullable()->comment('Hex code e.g. #ff0000');
            $table->string('secondary_color', 7)->nullable()->comment('Hex code e.g. #00ff00');
            $table->string('accent_color', 7)->nullable()->comment('Hex code e.g. #0000ff');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_colors');
    }
};
