
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blogs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('author_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('title', 255);
            $table->string('slug', 255)->unique();

            $table->string('excerpt', 500)->nullable();
            $table->longText('content');

            $table->string('featured_image', 500)->nullable();
            $table->string('featured_image_alt', 255)->nullable();

            $table->string('status', 30)->default('draft');

            $table->boolean('is_featured')->default(false);

            $table->unsignedInteger('views_count')->default(0);

            $table->timestamp('published_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at']);
            $table->index(['is_featured', 'status']);
            $table->index('author_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blogs');
    }
};
