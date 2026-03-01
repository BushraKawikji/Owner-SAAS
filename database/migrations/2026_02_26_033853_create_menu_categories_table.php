<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('menu_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_source_id')->constrained('content_sources')->cascadeOnDelete();
            $table->string('name', 255);
            $table->unsignedSmallInteger('display_order')->default(0);
            $table->boolean('is_ai_generated')->default(false);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_categories');
    }
};
