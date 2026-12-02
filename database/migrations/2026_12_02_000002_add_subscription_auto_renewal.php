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
        $schema->table('saas_subscription_payments', function (Blueprint $table) {
            $table->text('renewal_consent_ip')->nullable();
            $table->boolean('automatic_renewal')->default(false);
        });
        $schema->create('saas_subscription_renewals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained('saas_tenants')->cascadeOnDelete();
            $table->foreignId('consent_payment_id')->constrained('saas_subscription_payments')->cascadeOnDelete();
            $table->text('card_token');
            $table->string('customer_code');
            $table->timestamp('attempted_expiry')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (DB::getDefaultConnection() === 'saas_tenant') {
            return;
        }

        $schema = Schema::connection('saas_landlord');
        $schema->dropIfExists('saas_subscription_renewals');
        $schema->table('saas_subscription_payments', function (Blueprint $table) {
            $table->dropColumn(['renewal_consent_ip', 'automatic_renewal']);
        });
    }
};
