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

        Schema::connection('saas_landlord')->create('saas_subscription_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('saas_tenants')->nullOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained('saas_plans')->nullOnDelete();
            $table->string('invoice_number', 32)->unique();
            $table->string('transaction_id', 32)->nullable()->unique();
            $table->unsignedBigInteger('amount_cents');
            $table->string('currency', 3);
            $table->unsignedInteger('seat_count');
            $table->unsignedInteger('duration_days');
            $table->unsignedBigInteger('requested_by_user_id');
            $table->text('checkout_token')->nullable();
            $table->timestamp('checkout_expires_at');
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (DB::getDefaultConnection() !== 'saas_tenant') {
            Schema::connection('saas_landlord')->dropIfExists('saas_subscription_payments');
        }
    }
};
