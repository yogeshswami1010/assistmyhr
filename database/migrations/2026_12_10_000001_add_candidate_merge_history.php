<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('candidate_profile_activities', 'source_application_id')) {
            Schema::table('candidate_profile_activities', function (Blueprint $table) {
                $table->unsignedInteger('source_application_id')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::table('candidate_profile_activities', function (Blueprint $table) {
            $table->dropColumn('source_application_id');
        });
    }
};
