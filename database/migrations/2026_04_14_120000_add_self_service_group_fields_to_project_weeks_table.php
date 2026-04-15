<?php

use App\Models\ProjectWeek;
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
        Schema::table('project_weeks', function (Blueprint $table): void {
            $table->string('grouping_mode')
                ->default(ProjectWeek::GROUPING_MODE_TEACHER_MANAGED)
                ->after('published_at');
            $table->unsignedInteger('self_group_max_students')
                ->nullable()
                ->after('grouping_mode');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('project_weeks', function (Blueprint $table): void {
            $table->dropColumn(['grouping_mode', 'self_group_max_students']);
        });
    }
};
