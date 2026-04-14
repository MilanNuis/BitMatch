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
        Schema::create('project_week_published_groups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_week_id');
            $table->foreignId('project_assignment_id')->nullable();
            $table->string('name');
            $table->timestamps();

            $table->foreign('project_week_id', 'pw_pub_groups_week_fk')
                ->references('id')
                ->on('project_weeks')
                ->cascadeOnDelete();
            $table->foreign('project_assignment_id', 'pw_pub_groups_assign_fk')
                ->references('id')
                ->on('project_assignments')
                ->nullOnDelete();
        });

        Schema::create('project_week_published_group_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_week_published_group_id');
            $table->foreignId('user_id');
            $table->timestamps();

            $table->unique(['project_week_published_group_id', 'user_id'], 'published_group_member_unique');
            $table->foreign('project_week_published_group_id', 'pw_pub_members_group_fk')
                ->references('id')
                ->on('project_week_published_groups')
                ->cascadeOnDelete();
            $table->foreign('user_id', 'pw_pub_members_user_fk')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_week_published_group_members');
        Schema::dropIfExists('project_week_published_groups');
    }
};
