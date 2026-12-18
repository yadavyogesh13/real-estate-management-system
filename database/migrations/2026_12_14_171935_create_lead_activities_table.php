
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_activities', function (Blueprint $table) {
            $table->id();

            $table->foreignId('lead_id')
                ->constrained('leads')
                ->cascadeOnDelete();

            $table->foreignId('performed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('activity_type', 30);
            // call, email, whatsapp, sms, meeting,
            // site_visit, note, follow_up, status_change

            $table->string('subject', 255)->nullable();

            $table->longText('description')->nullable();

            $table->string('outcome', 100)->nullable();
            // answered, not_answered, interested,
            // not_interested, callback_requested, etc.

            $table->timestamp('activity_at')->useCurrent();

            $table->timestamp('next_follow_up_at')->nullable();

            // Optional extra data, such as message IDs or call duration.
            $table->json('metadata')->nullable();

            $table->timestamps();

            $table->index(
                ['lead_id', 'activity_at'],
                'lead_activities_lead_date_index'
            );

            $table->index(
                ['performed_by', 'activity_at'],
                'lead_activities_user_date_index'
            );

            $table->index('activity_type');
            $table->index('next_follow_up_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_activities');
    }
};
