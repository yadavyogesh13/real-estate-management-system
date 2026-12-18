<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();

            // Property creator. Keep the property if the user is deleted.
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Master data relationships.
            $table->foreignId('category_id')
                ->constrained('categories')
                ->restrictOnDelete();

            $table->foreignId('location_id')
                ->constrained('locations')
                ->restrictOnDelete();

            // Basic property information.
            $table->string('title', 255);
            $table->string('slug', 255)->unique();
            $table->string('property_code', 50)->unique();
            $table->longText('description')->nullable();

            // Listing information.
            $table->string('listing_type', 30);
            // sale, rent, lease

            $table->string('transaction_type', 30)->nullable();
            // new, resale

            $table->string('property_condition', 30)->nullable();
            // ready_to_move, under_construction

            // Pricing.
            $table->decimal('price', 15, 2);
            $table->boolean('price_negotiable')->default(false);

            $table->decimal('maintenance_charge', 12, 2)
                ->nullable();

            $table->decimal('security_deposit', 12, 2)
                ->nullable();

            // Property area.
            $table->decimal('area', 12, 2);
            $table->string('area_unit', 20)->default('sqft');
            // sqft, sqm, acre

            // Property configuration.
            $table->unsignedSmallInteger('bedrooms')->nullable();
            $table->unsignedSmallInteger('bathrooms')->nullable();
            $table->unsignedSmallInteger('balconies')->nullable();

            $table->unsignedSmallInteger('floor_number')->nullable();
            $table->unsignedSmallInteger('total_floors')->nullable();

            $table->string('furnishing_status', 30)->nullable();
            // furnished, semi_furnished, unfurnished

            $table->unsignedSmallInteger('parking_spaces')->nullable();

            $table->string('facing', 30)->nullable();

            $table->date('possession_date')->nullable();

            // Address and map coordinates.
            $table->text('address')->nullable();

            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            // Publication status.
            $table->string('status', 30)->default('draft');
            // draft, published, sold, rented, inactive

            $table->boolean('is_featured')->default(false);

            $table->timestamp('published_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Frequently used filters.
            $table->index(
                ['category_id', 'status'],
                'properties_category_status_index'
            );

            $table->index(
                ['location_id', 'status'],
                'properties_location_status_index'
            );

            $table->index(
                ['listing_type', 'status'],
                'properties_listing_status_index'
            );

            $table->index(
                ['price', 'status'],
                'properties_price_status_index'
            );

            $table->index(
                ['is_featured', 'status'],
                'properties_featured_status_index'
            );

            $table->index('user_id');
            $table->index('published_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
