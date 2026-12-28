<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (DB::getDefaultConnection() === 'saas_tenant') {
            return;
        }

        $schema = Schema::connection('saas_landlord');
        $schema->create('saas_zoho_sign_senders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained('saas_tenants')->cascadeOnDelete();
            $table->string('zoho_user_id', 64)->unique();
            $table->string('email')->unique();
            $table->text('credentials');
            $table->timestamps();
        });
        $schema->table('saas_zoho_sign_requests', function (Blueprint $table) {
            // Null identifies envelopes created using the original platform account.
            $table->unsignedBigInteger('sender_id')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::getDefaultConnection() === 'saas_tenant') {
            return;
        }

        $schema = Schema::connection('saas_landlord');
        $schema->table('saas_zoho_sign_requests', fn (Blueprint $table) => $table->dropColumn('sender_id'));
        $schema->dropIfExists('saas_zoho_sign_senders');
    }
};
