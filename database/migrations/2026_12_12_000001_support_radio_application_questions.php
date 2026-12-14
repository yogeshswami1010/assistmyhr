<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->string('type', 16)->default('text')->change();
        });

        DB::table('questions')
            ->whereNotNull('answer_type')
            ->whereRaw("TRIM(answer_type) <> ''")
            ->where(fn ($query) => $query->where('type', '')
                ->orWhere(fn ($query) => $query->where('type', 'file')->where('is_knockout', true)))
            ->update(['type' => 'radio']);
    }

    public function down(): void
    {
        if (DB::table('questions')->whereNotIn('type', ['text', 'file'])->exists()) {
            throw new \RuntimeException('Cannot restore the original enum while other question types exist.');
        }

        Schema::table('questions', function (Blueprint $table) {
            $table->enum('type', ['text', 'file'])->default('text')->change();
        });
    }
};
