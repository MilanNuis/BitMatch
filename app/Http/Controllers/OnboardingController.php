<?php

namespace App\Http\Controllers;

use App\Http\Requests\OnboardingRequest;
use App\Models\Classroom;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OnboardingController extends Controller
{
    /**
     * Display the onboarding page.
     */
    public function create(Request $request): Response
    {
        $user = $request->user()->load(['userSkills.skill']);

        return Inertia::render('Onboarding/Create', [
            'proficiencyLevels' => config('onboarding.proficiency_levels', []),
            'skills' => Skill::query()
                ->orderBy('category')
                ->orderBy('name')
                ->get(['id', 'name', 'category']),
            'initialName' => $user->name,
            'initialClassId' => $user->class_id,
            'classes' => Classroom::query()->orderBy('name')->get(['id', 'name']),
            'initialSkills' => $user->userSkills->map(fn ($userSkill): array => [
                'skill_id' => $userSkill->skill_id,
                'custom_skill_name' => $userSkill->custom_skill_name,
                'proficiency_level' => $userSkill->proficiency_level,
            ])->values(),
        ]);
    }

    /**
     * Persist onboarding data.
     */
    public function store(OnboardingRequest $request): RedirectResponse
    {
        $validated = $request->validatedWithNormalizedSkills();

        if (empty($validated['skills'])) {
            return back()->withErrors(['skills' => 'Add at least one skill.']);
        }

        /** @var User $user */
        $user = $request->user();
        $user->name = $validated['name'];
        $user->developer_type = $validated['developer_type'];
        $user->class_id = $validated['class_id'];
        $user->onboarding_completed_at = now();
        $user->save();

        $user->userSkills()->delete();
        $user->userSkills()->createMany($validated['skills']);

        return redirect()->route('dashboard');
    }
}
