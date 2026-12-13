
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {

            $table->id();

            // Self-referencing parent location
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('locations')
                ->nullOnDelete();

            $table->string('name', 150);

            // Example: india, maharashtra, thane, kalyan
            $table->string('slug', 180);

            // country, state, district, city, locality, area
            $table->string('location_type', 30);

            // Postal code where applicable
            $table->string('pincode', 10)->nullable();

            // Optional external reference code
            $table->string('code', 30)->nullable();

            $table->boolean('is_active')->default(true);

            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            // Fetch children of a particular location
            $table->index(
                ['parent_id', 'is_active'],
                'locations_parent_active_index'
            );

            // Search location by type
            $table->index(
                ['location_type', 'is_active'],
                'locations_type_active_index'
            );

            // Location slug is indexed, not globally unique.
            // Different cities can have identically named localities.
            $table->index('slug');

            // Optional postal code lookup
            $table->index('pincode');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
