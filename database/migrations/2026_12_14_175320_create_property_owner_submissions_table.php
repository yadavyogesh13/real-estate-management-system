
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_owner_submissions', function (Blueprint $table) {
            $table->id();

            // Owner contact information
            $table->string('owner_name', 150);
            $table->string('owner_email', 150)->nullable();
            $table->string('owner_phone', 20);
            $table->string('alternate_phone', 20)->nullable();

            // Property information
            $table->foreignId('category_id')
                ->nullable()
                ->constrained('categories')
                ->nullOnDelete();

            $table->foreignId('location_id')
                ->nullable()
                ->constrained('locations')
                ->nullOnDelete();

            $table->string('property_title', 255);
            $table->string('listing_type', 30); // sale, rent, lease

            $table->decimal('expected_price', 15, 2)->nullable();
            $table->boolean('price_negotiable')->default(false);

            $table->decimal('area', 12, 2)->nullable();
            $table->string('area_unit', 20)->default('sqft');

            $table->unsignedSmallInteger('bedrooms')->nullable();
            $table->unsignedSmallInteger('bathrooms')->nullable();

            $table->text('address')->nullable();
            $table->longText('description')->nullable();

            // Uploaded image paths (stored as JSON array)
            $table->json('images')->nullable();

            // Submission review workflow
            $table->string('status', 30)->default('pending');

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Property created after approval/conversion
            $table->foreignId('property_id')
                ->nullable()
                ->constrained('properties')
                ->nullOnDelete();

            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('converted_at')->nullable();

            $table->string('rejection_reason', 255)->nullable();
            $table->text('admin_notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
            $table->index('owner_phone');
            $table->index('owner_email');
            $table->index(['category_id', 'location_id']);
            $table->index('listing_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_owner_submissions');
    }
};
