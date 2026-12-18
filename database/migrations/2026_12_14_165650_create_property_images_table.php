
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_images', function (Blueprint $table) {
            $table->id();

            $table->foreignId('property_id')
                ->constrained('properties')
                ->cascadeOnDelete();

            $table->string('image_path', 500);
            $table->string('image_alt', 255)->nullable();

            $table->string('image_type', 30)->default('gallery');
            // cover, gallery, floor_plan, exterior, interior

            $table->unsignedInteger('sort_order')->default(0);

            $table->boolean('is_primary')->default(false);

            $table->timestamps();

            $table->index(
                ['property_id', 'image_type'],
                'property_images_property_type_index'
            );

            $table->index(
                ['property_id', 'sort_order'],
                'property_images_sort_order_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_images');
    }
};
