
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('amenities', function (Blueprint $table) {

            $table->id();

            $table->string('name', 150);

            // Example: swimming-pool, lift, parking
            $table->string('slug', 180)->unique();

            // Example: basic, security, recreation
            $table->string('group', 100)->nullable();

            // Bootstrap icon class or approved icon identifier
            $table->string('icon', 100)->nullable();

            $table->text('description')->nullable();

            $table->unsignedInteger('sort_order')->default(0);

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(
                ['group', 'is_active'],
                'amenities_group_active_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('amenities');
    }
};
