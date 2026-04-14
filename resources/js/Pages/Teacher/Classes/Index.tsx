import { Button } from '@/Components/ui/button';
import { Card, CardContent } from '@/Components/ui/card';
import { Input } from '@/Components/ui/input';
import TeacherLayout from '@/Layouts/TeacherLayout';
import { Head, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';
import { toast } from 'sonner';

type Props = {
    classes: Array<{ id: number; name: string; users_count: number }>;
};

export default function TeacherClassesIndex({ classes }: Props) {
    const classForm = useForm({ name: '' });

    const submitClass: FormEventHandler = (event) => {
        event.preventDefault();
        classForm.post(route('teacher.classes.store'), {
            onSuccess: () => {
                classForm.reset();
                toast.success('Klas toegevoegd.');
            },
            onError: () => toast.error('Klas toevoegen mislukt.'),
        });
    };

    return (
        <TeacherLayout title="Klassen" subtitle="Beheer klassen voor studentindeling">
            <Head title="Docent Klassen" />
            <div className="space-y-6">
                <Card>
                    <CardContent className="space-y-3 p-5">
                        <h2 className="text-lg font-semibold">Nieuwe klas</h2>
                        <form onSubmit={submitClass} className="flex gap-2">
                            <Input
                                value={classForm.data.name}
                                onChange={(e) => classForm.setData('name', e.target.value)}
                                placeholder="Bijv. SD2B"
                            />
                            <Button disabled={classForm.processing}>Toevoegen</Button>
                        </form>
                        {classForm.errors.name && (
                            <p className="text-sm text-red-600">{classForm.errors.name}</p>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardContent className="space-y-2 p-5">
                        <h2 className="text-lg font-semibold">Bestaande klassen</h2>
                        <div className="grid gap-2 md:grid-cols-3">
                            {classes.length === 0 && (
                                <p className="text-sm text-[#6b7280]">
                                    Nog geen klassen aangemaakt.
                                </p>
                            )}
                            {classes.map((classroom) => (
                                <div key={classroom.id} className="rounded-lg border border-[#e5e5e5] p-3">
                                    <p className="font-semibold">{classroom.name}</p>
                                    <p className="text-sm text-[#6b7280]">{classroom.users_count} studenten</p>
                                </div>
                            ))}
                        </div>
                    </CardContent>
                </Card>
            </div>
        </TeacherLayout>
    );
}
