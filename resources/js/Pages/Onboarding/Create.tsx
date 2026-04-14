import InputError from '@/Components/InputError';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Card, CardContent } from '@/Components/ui/card';
import { Input } from '@/Components/ui/input';
import { Head, useForm } from '@inertiajs/react';
import { X } from 'lucide-react';
import { FormEventHandler, useMemo, useState } from 'react';

type SkillCatalogItem = {
    id: number;
    name: string;
    category: string;
};

type UserSkillInput = {
    skill_id: number | null;
    custom_skill_name: string | null;
    proficiency_level: string;
};

type Props = {
    proficiencyLevels: string[];
    skills: SkillCatalogItem[];
    classes: { id: number; name: string }[];
    initialName: string;
    initialClassId: number | null;
    initialSkills: UserSkillInput[];
};

export default function OnboardingCreate({
    proficiencyLevels,
    skills,
    classes,
    initialName,
    initialClassId,
    initialSkills,
}: Props) {
    const [step, setStep] = useState(1);
    const [customSkillInput, setCustomSkillInput] = useState('');

    const { data, setData, post, processing, errors } = useForm({
        name: initialName ?? '',
        developer_type: '',
        class_id: initialClassId ? String(initialClassId) : '',
        skills:
            initialSkills.length > 0
                ? initialSkills
                : [
                      {
                          skill_id: null,
                          custom_skill_name: '',
                          proficiency_level: proficiencyLevels[0] ?? 'beginner',
                      },
                  ],
    });

    const selectedSkillKeys = useMemo(
        () =>
            new Set(
                data.skills.map((skill) =>
                    skill.skill_id
                        ? `id:${skill.skill_id}`
                        : `custom:${skill.custom_skill_name}`,
                ),
            ),
        [data.skills],
    );

    const selectedSkillLabels = useMemo(
        () =>
            data.skills
                .map((skill) => {
                    if (skill.skill_id) {
                        return skills.find((item) => item.id === skill.skill_id)?.name ?? '';
                    }

                    return skill.custom_skill_name ?? '';
                })
                .filter(Boolean),
        [data.skills, skills],
    );

    const toggleCatalogSkill = (skillId: number) => {
        if (selectedSkillKeys.has(`id:${skillId}`)) {
            setData(
                'skills',
                data.skills.filter((skill) => skill.skill_id !== skillId),
            );

            return;
        }

        setData('skills', [
            ...data.skills,
            {
                skill_id: skillId,
                custom_skill_name: null,
                proficiency_level: proficiencyLevels[1] ?? 'intermediate',
            },
        ]);
    };

    const addCustomSkill = () => {
        const normalizedSkill = customSkillInput.trim();

        if (!normalizedSkill || selectedSkillKeys.has(`custom:${normalizedSkill}`)) {
            setCustomSkillInput('');
            return;
        }

        setData('skills', [
            ...data.skills,
            {
                skill_id: null,
                custom_skill_name: normalizedSkill,
                proficiency_level: proficiencyLevels[1] ?? 'intermediate',
            },
        ]);

        setCustomSkillInput('');
    };

    const removeCustomSkill = (skillName: string) => {
        setData(
            'skills',
            data.skills.filter((skill) => skill.custom_skill_name !== skillName),
        );
    };

    const nextStep = () => {
        if (step === 1 && !data.name.trim()) {
            return;
        }
        if (step === 1 && !data.class_id) {
            return;
        }

        if (step === 2 && data.skills.length === 0) {
            return;
        }

        setStep((currentStep) => Math.min(currentStep + 1, 3));
    };

    const previousStep = () => {
        setStep((currentStep) => Math.max(currentStep - 1, 1));
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('onboarding.store'));
    };

    return (
        <div className="bitmatch-shell">
            <Head title="Onboarding" />

            <div className="mx-auto flex min-h-[85vh] max-w-4xl flex-col justify-between">
                <div className="pt-3">
                    <div className="mx-auto mb-6 flex w-fit items-center gap-2">
                        {[1, 2, 3].map((dot) => (
                            <span
                                key={dot}
                                className={`bitmatch-progress-dot ${dot === step ? 'bitmatch-progress-dot-active' : ''}`}
                            />
                        ))}
                    </div>

                    <Card className="mx-auto max-w-3xl">
                        <CardContent>
                            {step === 1 && (
                                <div className="mx-auto max-w-md py-4 text-center">
                                    <div className="mx-auto mb-6 flex h-16 w-16 items-center justify-center rounded-2xl bg-[#fbf6e8] text-2xl">
                                        *
                                    </div>
                                    <h1 className="text-4xl font-extrabold text-[#171717]">
                                        Welkom bij Bitmatch
                                    </h1>
                                    <p className="mt-3 text-lg text-[#6b7280]">
                                        Laten we je profiel opzetten zodat we je kunnen matchen
                                        met de beste projecten.
                                    </p>

                                    <div className="mt-10">
                                        <label
                                            htmlFor="name"
                                            className="mb-2 block text-base font-semibold text-[#171717]"
                                        >
                                            Hoe mogen we je noemen?
                                        </label>
                                        <Input
                                            id="name"
                                            value={data.name}
                                            onChange={(e) =>
                                                setData('name', e.target.value)
                                            }
                                            className="text-center"
                                        />
                                        <InputError className="mt-2" message={errors.name} />
                                    </div>
                                    <div className="mt-6">
                                        <label
                                            htmlFor="developer_type"
                                            className="mb-2 block text-base font-semibold text-[#171717]"
                                        >
                                            Wat voor developer ben je?
                                        </label>
                                        <select
                                            id="developer_type"
                                            value={data.developer_type}
                                            onChange={(e) =>
                                                setData('developer_type', e.target.value)
                                            }
                                            className="h-11 w-full rounded-xl border border-[#d9d9d9] px-3"
                                        >
                                            <option value="">Kies een rol</option>
                                            <option value="frontend">Frontend developer</option>
                                            <option value="backend">Backend developer</option>
                                            <option value="fullstack">Fullstack developer</option>
                                        </select>
                                        <InputError className="mt-2" message={errors.developer_type} />
                                    </div>
                                    <div className="mt-6">
                                        <label
                                            htmlFor="class_id"
                                            className="mb-2 block text-base font-semibold text-[#171717]"
                                        >
                                            In welke klas zit je?
                                        </label>
                                        <select
                                            id="class_id"
                                            value={data.class_id}
                                            onChange={(e) =>
                                                setData('class_id', e.target.value)
                                            }
                                            className="h-11 w-full rounded-xl border border-[#d9d9d9] px-3"
                                        >
                                            <option value="">Kies je klas</option>
                                            {classes.map((classroom) => (
                                                <option
                                                    key={classroom.id}
                                                    value={classroom.id}
                                                >
                                                    {classroom.name}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError className="mt-2" message={errors.class_id} />
                                    </div>
                                </div>
                            )}

                            {step === 2 && (
                                <div className="mx-auto max-w-2xl py-2 text-center">
                                    <div className="mx-auto mb-6 flex h-16 w-16 items-center justify-center rounded-2xl bg-[#fbf6e8] text-2xl">
                                        {'</>'}
                                    </div>
                                    <h1 className="text-4xl font-extrabold text-[#171717]">
                                        Wat zijn jouw skills?
                                    </h1>
                                    <p className="mt-3 text-lg text-[#6b7280]">
                                        Selecteer de technologieen waar je ervaring mee hebt.
                                    </p>

                                    <div className="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-4">
                                        {skills.map((skill) => {
                                            const isSelected = selectedSkillKeys.has(
                                                `id:${skill.id}`,
                                            );
                                            return (
                                                <Button
                                                    key={skill.id}
                                                    type="button"
                                                    variant={isSelected ? 'default' : 'outline'}
                                                    className="h-auto py-3"
                                                    onClick={() =>
                                                        toggleCatalogSkill(skill.id)
                                                    }
                                                >
                                                    {skill.name}
                                                </Button>
                                            );
                                        })}
                                    </div>

                                    <div className="mt-5 flex gap-2">
                                        <Input
                                            value={customSkillInput}
                                            placeholder="Eigen skill toevoegen..."
                                            onChange={(e) =>
                                                setCustomSkillInput(e.target.value)
                                            }
                                        />
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={addCustomSkill}
                                        >
                                            Toevoegen
                                        </Button>
                                    </div>

                                    <div className="mt-4 flex flex-wrap justify-center gap-2">
                                        {data.skills
                                            .filter((skill) => skill.custom_skill_name)
                                            .map((skill) => (
                                                <Badge
                                                    key={skill.custom_skill_name}
                                                    variant="active"
                                                    className="gap-1.5"
                                                >
                                                    {skill.custom_skill_name}
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            removeCustomSkill(
                                                                skill.custom_skill_name ?? '',
                                                            )
                                                        }
                                                        className="rounded-full p-0.5 hover:bg-white/70"
                                                    >
                                                        <X className="h-3 w-3" />
                                                    </button>
                                                </Badge>
                                            ))}
                                    </div>

                                    <p className="mt-5 text-sm font-medium text-[#6b7280]">
                                        {selectedSkillLabels.length} skills geselecteerd
                                    </p>
                                    <InputError className="mt-2" message={errors.skills} />
                                </div>
                            )}

                            {step === 3 && (
                                <div className="mx-auto max-w-2xl py-4 text-center">
                                    <div className="mx-auto mb-6 flex h-16 w-16 items-center justify-center rounded-2xl bg-[#fbf6e8] text-2xl">
                                        {'>>'}
                                    </div>
                                    <h1 className="text-4xl font-extrabold text-[#171717]">
                                        Je bent klaar, {data.name}!
                                    </h1>
                                    <p className="mt-3 text-lg text-[#6b7280]">
                                        We hebben je profiel aangemaakt met{' '}
                                        {selectedSkillLabels.length} skills.
                                    </p>

                                    <div className="mt-7 flex flex-wrap justify-center gap-2">
                                        {selectedSkillLabels.map((skillLabel) => (
                                            <Badge key={skillLabel}>{skillLabel}</Badge>
                                        ))}
                                    </div>
                                </div>
                            )}
                        </CardContent>
                    </Card>
                </div>

                <form onSubmit={submit} className="mt-8 flex items-center justify-between pb-3">
                    <Button
                        type="button"
                        variant="ghost"
                        onClick={previousStep}
                        disabled={step === 1}
                    >
                        Vorige
                    </Button>

                    {step < 3 ? (
                        <Button
                            type="button"
                            onClick={nextStep}
                            disabled={
                                (step === 1 && !data.name.trim()) ||
                                (step === 1 && !data.developer_type) ||
                                (step === 1 && !data.class_id) ||
                                (step === 2 && data.skills.length === 0)
                            }
                        >
                            Volgende
                        </Button>
                    ) : (
                        <Button type="submit" disabled={processing}>
                            Start met matchen
                        </Button>
                    )}
                </form>
            </div>
        </div>
    );
}
