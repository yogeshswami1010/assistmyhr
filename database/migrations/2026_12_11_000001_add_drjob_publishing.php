<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('jobs', 'publish_on_drjob')) {
            Schema::table('jobs', fn (Blueprint $table) => $table->boolean('publish_on_drjob')->default(false));
        }
    }

    public function down(): void
    {
        Schema::table('jobs', fn (Blueprint $table) => $table->dropColumn('publish_on_drjob'));
    }
};
