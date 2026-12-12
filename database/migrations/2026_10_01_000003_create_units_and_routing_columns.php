<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Organisational structure.
 *
 * Disposisi used to be a free-text pick of any user
 * (Select::make('kepada_user_id')->options(User::pluck('name','id'))), so a staff
 * member could route a letter straight to the director, and a letter could jump
 * sideways to a sub-department in another department without the new department
 * head ever seeing it.
 *
 * Units give the hierarchy a shape: sub-department -> department -> direksi, with
 * every user attached to exactly one unit. Routing rules are then derived from
 * the unit tree rather than hardcoded per employee.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->string('type'); // 'direksi' | 'departement' | 'sub_departement'
            $table->foreignId('parent_id')->nullable()->constrained('units')->cascadeOnDelete();
            $table->unsignedTinyInteger('level')->default(1); // 1 direksi, 2 dept, 3 sub-dept
            $table->timestamps();

            $table->index(['type', 'parent_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
        });

        // Per-hop audit data so a letter's journey can be reconstructed and so a
        // disposition can no longer be silently reassigned mid-flight.
        Schema::table('disposisis', function (Blueprint $table) {
            $table->unsignedTinyInteger('step')->default(1);
            $table->foreignId('dari_unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->foreignId('kepada_unit_id')->nullable()->constrained('units')->nullOnDelete();
        });

        // The routing rule is enforced per recipient, and the same user can be
        // the recipient of several dispositions.
        Schema::table('disposisis', function (Blueprint $table) {
            $table->index(['kepada_user_id', 'status'], 'disp_kepada_status_idx');
        });
    }

    public function down(): void
    {
        Schema::table('disposisis', function (Blueprint $table) {
            $table->dropIndex('disp_kepada_status_idx');
            $table->dropColumn(['step', 'dari_unit_id', 'kepada_unit_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('unit_id');
        });

        Schema::dropIfExists('units');
    }
};
