
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();

            // The user who performed the action.
            // Null for automated/system activities or deleted users.
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Polymorphic reference to the affected model.
            // Examples: Property, Lead, SiteVisit, Blog.
            $table->nullableMorphs('subject');

            // Examples: property.created, lead.updated, user.deleted
            $table->string('action', 100);

            $table->text('description')->nullable();

            // Store safe before/after values or other audit metadata.
            $table->json('properties')->nullable();

            // Store hashes, not raw IP addresses.
            $table->char('ip_hash', 64)->nullable();

            $table->text('user_agent')->nullable();

            $table->timestamps();

            $table->index(
                ['action', 'created_at'],
                'activity_logs_action_created_idx'
            );

            $table->index(
                ['user_id', 'created_at'],
                'activity_logs_user_created_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
