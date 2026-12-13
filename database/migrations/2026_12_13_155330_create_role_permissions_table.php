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
        Schema::create('role_permissions', function (Blueprint $table) {
            $table->id();
            
              // Reference to roles table
            $table->foreignId('role_id')
                ->constrained('roles')
                ->cascadeOnDelete();

            // Reference to permissions table
            $table->foreignId('permission_id')
                ->constrained('permissions')
                ->cascadeOnDelete();

            $table->timestamps();

            // Prevent duplicate permission assignment
            $table->unique(
                ['role_id', 'permission_id'],
                'role_permissions_role_permission_unique'
            );

            // Useful for finding all roles assigned a permission
            $table->index('permission_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('role_permissions');
    }
};
