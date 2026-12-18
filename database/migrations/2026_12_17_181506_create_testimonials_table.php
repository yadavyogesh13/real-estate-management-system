
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();

            $table->string('customer_name', 150);

            $table->string('designation', 150)->nullable();

            $table->string('location', 150)->nullable();

            $table->text('content');

            // Customer profile image
            $table->string('image', 500)->nullable();

            // Rating from 1 to 5
            $table->unsignedTinyInteger('rating')->default(5);

            $table->boolean('is_featured')->default(false);

            $table->boolean('is_active')->default(true);

            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['is_active', 'is_featured']);
            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('testimonials');
    }
};