
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {

            // User's primary role.
            // Nullable to support existing accounts during migration.
            // New registrations will be required to have a role.
            $table->foreignId('role_id')
                ->nullable()
                ->after('id')
                ->constrained('roles')
                ->restrictOnDelete();

            // User mobile number
            $table->string('phone', 20)->nullable();

            // Profile image path
            $table->string('profile_image')->nullable();

            // Account status
            $table->string('status', 20)->default('active')->index();

            // Soft delete support
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {

            $table->dropForeign(['role_id']);

            $table->dropColumn([
                'role_id',
                'phone',
                'profile_image',
                'status',
                'deleted_at',
            ]);
        });
    }
};
