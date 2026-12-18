<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();

            // Examples: general, contact, seo, business
            $table->string('group', 100)->default('general');

            // Examples: site_name, site_logo, contact_email
            $table->string('key', 150);

            // Stored value; may contain text or JSON
            $table->longText('value')->nullable();

            // string, text, boolean, integer, json, image
            $table->string('type', 30)->default('string');

            $table->string('label', 150)->nullable();
            $table->text('description')->nullable();

            // Whether this setting can be exposed publicly
            $table->boolean('is_public')->default(false);

            $table->timestamps();

            $table->unique(['group', 'key']);
            $table->index(['group', 'is_public']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};