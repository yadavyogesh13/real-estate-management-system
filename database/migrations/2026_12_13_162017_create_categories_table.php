
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {

            $table->id();

            // Self-referencing foreign key.
            // NULL means this is a parent category.
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('categories')
                ->nullOnDelete();

            $table->string('name', 150);

            // Example: residential, apartment, commercial
            $table->string('slug', 180)->unique();

            $table->text('description')->nullable();

            // Display order in frontend/admin
            $table->unsignedInteger('sort_order')->default(0);

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            // Useful for fetching child categories
            $table->index(
                ['parent_id', 'is_active'],
                'categories_parent_active_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
