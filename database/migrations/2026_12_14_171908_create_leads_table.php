
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();

            // Sales employee assigned to this lead.
            $table->foreignId('assigned_to')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // User who created the lead.
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Customer contact information.
            $table->string('name', 150);
            $table->string('email', 150)->nullable();
            $table->string('phone', 20);
            $table->string('alternate_phone', 20)->nullable();

            // Enquiry information.
            $table->string('source', 50)->default('website');
            // website, phone, whatsapp, facebook, instagram,
            // walk_in, referral, property_portal, other

            $table->string('source_reference', 255)->nullable();
            // External campaign ID, form ID, portal reference, etc.

            $table->text('message')->nullable();

            // Lead pipeline.
            $table->string('status', 30)->default('new');
            // new, contacted, qualified, visit_scheduled,
            // negotiation, converted, lost

            $table->string('priority', 20)->default('medium');
            // low, medium, high, urgent

            // Customer requirements.
            $table->decimal('budget_min', 15, 2)->nullable();
            $table->decimal('budget_max', 15, 2)->nullable();

            $table->string('preferred_listing_type', 30)->nullable();
            // sale, rent, lease

            $table->foreignId('preferred_category_id')
                ->nullable()
                ->constrained('categories')
                ->nullOnDelete();

            $table->foreignId('preferred_location_id')
                ->nullable()
                ->constrained('locations')
                ->nullOnDelete();

            $table->unsignedSmallInteger('preferred_bedrooms')
                ->nullable();

            $table->decimal('preferred_area_min', 12, 2)->nullable();
            $table->decimal('preferred_area_max', 12, 2)->nullable();

            // Sales follow-up tracking.
            $table->timestamp('last_contacted_at')->nullable();
            $table->timestamp('next_follow_up_at')->nullable();

            // Conversion and lost lead tracking.
            $table->timestamp('converted_at')->nullable();
            $table->timestamp('lost_at')->nullable();
            $table->string('lost_reason', 255)->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Search and CRM dashboard indexes.
            $table->index('phone');
            $table->index('email');

            $table->index(
                ['status', 'priority'],
                'leads_status_priority_index'
            );

            $table->index(
                ['assigned_to', 'status'],
                'leads_assigned_status_index'
            );

            $table->index(
                ['source', 'status'],
                'leads_source_status_index'
            );

            $table->index('next_follow_up_at');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
