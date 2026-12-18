
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_documents', function (Blueprint $table) {
            $table->id();

            $table->foreignId('property_id')
                ->constrained('properties')
                ->cascadeOnDelete();

            $table->foreignId('uploaded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('document_name', 255);

            $table->string('document_type', 50);
            // ownership, agreement, tax_receipt, floor_plan, other

            $table->string('file_path', 500);

            $table->string('visibility', 20)->default('private');
            // private, public

            $table->timestamps();

            $table->index(
                ['property_id', 'document_type'],
                'property_documents_property_type_index'
            );

            $table->index('uploaded_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_documents');
    }
};
