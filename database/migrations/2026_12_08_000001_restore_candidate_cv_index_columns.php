<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $columns = Schema::getColumnListing('job_applications');

        Schema::table('job_applications', function (Blueprint $table) use ($columns) {
            foreach (['cv_text', 'parsed_cv_data', 'cv_job_titles', 'cv_skills_text', 'cv_location_text'] as $column) {
                if (!in_array($column, $columns, true)) $table->longText($column)->nullable();
            }
            if (!in_array('cv_experience_years', $columns, true)) $table->decimal('cv_experience_years', 8, 1)->nullable();
            if (!in_array('cv_indexed_at', $columns, true)) $table->timestamp('cv_indexed_at')->nullable();
            if (!in_array('cv_index_failed', $columns, true)) $table->boolean('cv_index_failed')->default(false);
        });
    }

    public function down(): void
    {
        // These columns may predate this migration and contain candidate data.
    }
};
