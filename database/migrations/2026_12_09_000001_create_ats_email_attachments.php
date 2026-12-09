<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $attachments = 'ats_email_attachments';
        $references = [
            ['candidate_email_message_id', 'candidate_email_messages', 'ats_attach_email_fk', 'ats_attach_email_unique'],
            ['client_review_message_id', 'candidate_client_review_messages', 'ats_attach_review_fk', 'ats_attach_review_unique'],
        ];
        $mysql = in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);
        $columnTypes = [];
        $integerTypes = ['tinyint' => 'tinyInteger', 'smallint' => 'smallInteger', 'mediumint' => 'mediumInteger', 'int' => 'integer', 'bigint' => 'bigInteger'];

        foreach ($references as [$column, $parent]) {
            $id = collect(Schema::getColumns($parent))->firstWhere('name', 'id');
            if (!$id) {
                throw new \RuntimeException("Cannot create email attachments because {$parent}.id is missing.");
            }
            $columnTypes[$column] = [
                $integerTypes[$id['type_name']] ?? 'integer',
                !$mysql || str_contains(strtolower($id['type']), 'unsigned'),
            ];
        }

        if (!Schema::hasTable($attachments)) {
            Schema::create($attachments, function (Blueprint $table) use ($references, $columnTypes) {
                $table->id();
                $table->string('name', 191);
                $table->string('fingerprint', 64);
                $table->longText('content');
                foreach ($references as [$column, $parent, $foreign, $unique]) {
                    [$method, $unsigned] = $columnTypes[$column];
                    $table->{$method}($column)->unsigned($unsigned)->nullable();
                    $table->unique([$column, 'fingerprint'], $unique);
                    $table->foreign($column, $foreign)->references('id')->on($parent)->cascadeOnDelete();
                }
            });

            return;
        }

        // MySQL can leave the table behind when an ALTER TABLE statement fails.
        $existingForeignKeys = array_column(Schema::getForeignKeys($attachments), 'columns');
        foreach ($references as [$column, $parent, $foreign, $unique]) {
            if (!in_array([$column], $existingForeignKeys, true)) {
                if ($mysql) {
                    [$method, $unsigned] = $columnTypes[$column];
                    Schema::table($attachments, function (Blueprint $table) use ($column, $method, $unsigned) {
                        $table->{$method}($column)->unsigned($unsigned)->nullable()->change();
                    });
                }
                Schema::table($attachments, function (Blueprint $table) use ($column, $parent, $foreign) {
                    $table->foreign($column, $foreign)->references('id')->on($parent)->cascadeOnDelete();
                });
            }
            if (!Schema::hasIndex($attachments, $unique)) {
                Schema::table($attachments, function (Blueprint $table) use ($column, $unique) {
                    $table->unique([$column, 'fingerprint'], $unique);
                });
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ats_email_attachments');
    }
};
