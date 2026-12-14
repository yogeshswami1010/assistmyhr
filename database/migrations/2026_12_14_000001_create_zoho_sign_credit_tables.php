<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDefaultConnection() === 'saas_tenant') {
            return;
        }

        $schema = Schema::connection('saas_landlord');
        $schema->create('saas_sign_credit_pool', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->unsignedInteger('capacity')->nullable();
        });
        DB::connection('saas_landlord')->table('saas_sign_credit_pool')->insert(['id' => 1]);

        $schema->create('saas_sign_credit_allocations', function (Blueprint $table) {
            $table->foreignId('tenant_id')->constrained('saas_tenants')->cascadeOnDelete();
            $table->primary('tenant_id');
            $table->unsignedInteger('capacity');
        });
        $schema->create('saas_sign_credit_usage', function (Blueprint $table) {
            $table->string('request_id', 64)->primary();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->timestamp('sent_at')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::getDefaultConnection() !== 'saas_tenant') {
            $schema = Schema::connection('saas_landlord');
            $schema->dropIfExists('saas_sign_credit_usage');
            $schema->dropIfExists('saas_sign_credit_allocations');
            $schema->dropIfExists('saas_sign_credit_pool');
        }
    }
};