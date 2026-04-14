<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('project_preferences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_week_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_assignment_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rank');
            $table->timestamps();

            $table->unique(['user_id', 'project_week_id', 'rank'], 'proj_pref_user_week_rank_uq');
            $table->unique(
                ['user_id', 'project_week_id', 'project_assignment_id'],
                'proj_pref_user_week_assign_uq',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_preferences');
    }
};
