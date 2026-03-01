<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('content_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->enum('source_type', ['hungerstation', 'website', 'ai_generated', 'ai_completed']);
            $table->text('source_url')->nullable();
            $table->enum('extraction_status', ['pending', 'complete', 'partial', 'failed'])->default('pending');
            $table->json('completeness_flags')->nullable();
            $table->timestamp('extracted_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_sources');
    }
};
