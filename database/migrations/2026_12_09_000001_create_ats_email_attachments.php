<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('ats_email_attachments', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('candidate_email_message_id')->nullable();
            $table->unsignedInteger('client_review_message_id')->nullable();
            $table->string('name', 191);
            $table->string('fingerprint', 64);
            $table->longText('content');
            $table->foreign('candidate_email_message_id', 'ats_attach_email_fk')->references('id')->on('candidate_email_messages')->cascadeOnDelete();
            $table->foreign('client_review_message_id', 'ats_attach_review_fk')->references('id')->on('candidate_client_review_messages')->cascadeOnDelete();
            $table->unique(['candidate_email_message_id', 'fingerprint'], 'ats_attach_email_unique');
            $table->unique(['client_review_message_id', 'fingerprint'], 'ats_attach_review_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ats_email_attachments');
    }
};
