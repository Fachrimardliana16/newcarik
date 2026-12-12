<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddEventColumnToActivityLogTable extends Migration
{
    public function up()
    {
        // activitylog v5 writes the old `properties` payload into the new `attribute_changes`
        // column, so the column must exist; it is added here (guarded) before the `event` column.
        foreach (['attribute_changes' => 'json', 'event' => 'string'] as $column => $type) {
            if (Schema::connection(config('activitylog.database_connection'))->hasColumn(config('activitylog.table_name'), $column)) {
                continue;
            }

            Schema::connection(config('activitylog.database_connection'))->table(config('activitylog.table_name'), function (Blueprint $table) use ($column, $type) {
                $type === 'json'
                    ? $table->json($column)->nullable()->after('description')
                    : $table->string($column)->nullable()->after('subject_type');
            });
        }
    }

    public function down()
    {
        Schema::connection(config('activitylog.database_connection'))->table(config('activitylog.table_name'), function (Blueprint $table) {
            $table->dropColumn('event');
        });
    }
}
