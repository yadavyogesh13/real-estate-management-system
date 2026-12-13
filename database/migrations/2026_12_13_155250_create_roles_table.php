<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();

            // Role name: Super Admin, Admin, Manager, Agent
            $table->string('name', 100);

            // Unique identifier: super-admin, admin, manager
            $table->string('slug', 100)->unique();

            // Optional role description
            $table->text('description')->nullable();

            // Enable or disable this role
            $table->boolean('is_active')->default(true);
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};
