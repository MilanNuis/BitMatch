<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $groups = DB::table('project_week_published_groups')
            ->whereNull('created_by_user_id')
            ->get(['id']);

        foreach ($groups as $group) {
            $firstMemberId = DB::table('project_week_published_group_members')
                ->where('project_week_published_group_id', $group->id)
                ->orderBy('id')
                ->value('user_id');

            if ($firstMemberId === null) {
                continue;
            }

            DB::table('project_week_published_groups')
                ->where('id', $group->id)
                ->update([
                    'created_by_user_id' => $firstMemberId,
                    'updated_at' => now(),
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op: we do not unset ownership on rollback.
    }
};
