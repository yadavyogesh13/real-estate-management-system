
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_seo', function (Blueprint $table) {
            $table->id();

            $table->foreignId('property_id')
                ->unique()
                ->constrained('properties')
                ->cascadeOnDelete();

            $table->string('meta_title', 255)->nullable();

            $table->text('meta_description')->nullable();

            $table->text('meta_keywords')->nullable();

            $table->string('canonical_url', 500)->nullable();

            $table->string('og_image', 500)->nullable();

            $table->string('robots', 50)->nullable();
            // index, noindex, follow, nofollow

            $table->timestamps();

            $table->index('canonical_url');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_seo');
    }
};
