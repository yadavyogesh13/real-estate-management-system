
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();

            // Visitor details
            $table->string('name', 150);
            $table->string('email', 150)->nullable();
            $table->string('phone', 20)->nullable();

            // Enquiry details
            $table->string('subject', 255)->nullable();
            $table->longText('message');

            // Website, WhatsApp, referral, etc.
            $table->string('source', 50)->default('website');

            // Admin/employee handling the enquiry
            $table->foreignId('assigned_to')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // User who manually created the record, if applicable
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('status', 30)->default('new');

            // Track an admin response
            $table->longText('reply_message')->nullable();
            $table->timestamp('replied_at')->nullable();

            $table->timestamp('closed_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
            $table->index(['assigned_to', 'status']);
            $table->index('email');
            $table->index('phone');
            $table->index('source');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
    }
};
