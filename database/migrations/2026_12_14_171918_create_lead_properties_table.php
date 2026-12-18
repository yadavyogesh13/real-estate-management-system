
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_properties', function (Blueprint $table) {
            $table->id();

            $table->foreignId('lead_id')
                ->constrained('leads')
                ->cascadeOnDelete();

            $table->foreignId('property_id')
                ->constrained('properties')
                ->cascadeOnDelete();

            // Is this the customer's primary interested property?
            $table->boolean('is_primary')->default(false);

            // Customer's interest in this particular property.
            $table->string('interest_status', 30)->default('interested');
            // interested, contacted, visit_requested,
            // shortlisted, rejected, booked

            $table->text('notes')->nullable();

            $table->timestamps();

            // Avoid duplicate lead-property combinations.
            $table->unique(
                ['lead_id', 'property_id'],
                'lead_properties_lead_property_unique'
            );

            $table->index('property_id');
            $table->index('interest_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_properties');
    }
};
