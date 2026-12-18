<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_views', function (Blueprint $table) {
            $table->id();

            $table->foreignId('property_id')
                ->constrained('properties')
                ->cascadeOnDelete();

            // Null for guest visitors.
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Hashed visitor identifier; never store the raw IP.
            $table->char('visitor_hash', 64)->nullable();

            // Optional hashed IP for privacy-conscious analytics.
            $table->char('ip_hash', 64)->nullable();

            $table->text('user_agent')->nullable();
            $table->string('referrer', 500)->nullable();

            $table->timestamp('viewed_at')->useCurrent();

            $table->timestamps();

            $table->index(
                ['property_id', 'viewed_at'],
                'property_views_property_viewed_idx'
            );

            $table->index(
                ['user_id', 'viewed_at'],
                'property_views_user_viewed_idx'
            );

            $table->index(
                ['visitor_hash', 'viewed_at'],
                'property_views_visitor_viewed_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_views');
    }
};
