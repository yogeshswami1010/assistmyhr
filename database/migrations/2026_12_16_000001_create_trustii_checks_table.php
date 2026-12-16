<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trustii_checks', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 64);
            $table->unsignedBigInteger('application_id');
            $table->unsignedBigInteger('requested_by');
            $table->uuid('package_id');
            $table->uuid('inquiry_id')->nullable();
            $table->string('status');
            $table->timestamps();
            $table->unique(['tenant_id', 'application_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trustii_checks');
    }
};
