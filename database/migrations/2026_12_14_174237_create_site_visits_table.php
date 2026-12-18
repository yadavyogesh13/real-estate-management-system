
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_visits', function (Blueprint $table) {
            $table->id();

            // Lead and property selected for the visit
            $table->foreignId('lead_id')
                ->constrained('leads')
                ->restrictOnDelete();

            $table->foreignId('property_id')
                ->constrained('properties')
                ->restrictOnDelete();

            // Employee responsible for the visit
            $table->foreignId('assigned_to')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Admin/employee who created the visit
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->dateTime('scheduled_at');

            $table->string('status', 30)->default('scheduled');

            // Where the customer and employee should meet
            $table->string('meeting_point', 255)->nullable();

            // Notes supplied by the customer
            $table->text('customer_notes')->nullable();

            // Internal notes for staff
            $table->text('internal_notes')->nullable();

            // Added after the visit
            $table->text('feedback')->nullable();

            // Example: interested, not_interested, follow_up_required
            $table->string('outcome', 50)->nullable();

            $table->string('cancellation_reason', 255)->nullable();

            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();

            $table->timestamps();

            // Search and reporting indexes
            $table->index(['scheduled_at', 'status']);
            $table->index(['assigned_to', 'scheduled_at']);
            $table->index(['lead_id', 'status']);
            $table->index(['property_id', 'scheduled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_visits');
    }
};
