import { Card, CardContent } from '@/Components/ui/card';
import TeacherLayout from '@/Layouts/TeacherLayout';
import { Head, Link } from '@inertiajs/react';
import { CalendarDays, GraduationCap, ListChecks, Users } from 'lucide-react';

type MetricProps = {
    metrics: { project_weeks: number; assignments: number; groups: number; students: number };
    recentProjectWeeks: Array<{
        id: number;
        name: string;
        start_date: string;
        end_date: string;
        is_published: boolean;
        assignments_count: number;
        published_groups_count: number;
    }>;
};

export default function TeacherOverview({ metrics, recentProjectWeeks }: MetricProps) {
    return (
        <TeacherLayout title="Overzicht" subtitle="Snelle samenvatting van lopende projectweken">
            <Head title="Docent Overzicht" />
            <div className="space-y-6">
                <div className="grid gap-4 md:grid-cols-4">
                    <Card><CardContent className="flex items-center gap-3 p-4"><CalendarDays className="h-4 w-4 text-[#f4c400]" /><div><p className="text-2xl font-semibold">{metrics.project_weeks}</p><p className="text-sm text-[#6b7280]">Projectweken</p></div></CardContent></Card>
                    <Card><CardContent className="flex items-center gap-3 p-4"><ListChecks className="h-4 w-4 text-[#f4c400]" /><div><p className="text-2xl font-semibold">{metrics.assignments}</p><p className="text-sm text-[#6b7280]">Opdrachten</p></div></CardContent></Card>
                    <Card><CardContent className="flex items-center gap-3 p-4"><Users className="h-4 w-4 text-[#f4c400]" /><div><p className="text-2xl font-semibold">{metrics.groups}</p><p className="text-sm text-[#6b7280]">Groepjes</p></div></CardContent></Card>
                    <Card><CardContent className="flex items-center gap-3 p-4"><GraduationCap className="h-4 w-4 text-[#f4c400]" /><div><p className="text-2xl font-semibold">{metrics.students}</p><p className="text-sm text-[#6b7280]">Studenten</p></div></CardContent></Card>
                </div>

                <Card>
                    <CardContent className="space-y-4 p-5">
                        <h2 className="text-lg font-semibold text-[#171717]">Recente projectweken</h2>
                        <div className="space-y-2">
                            {recentProjectWeeks.length === 0 && (
                                <p className="rounded-lg border border-dashed border-[#d9d9d9] px-4 py-4 text-sm text-[#6b7280]">
                                    Er zijn nog geen projectweken. Maak eerst een projectweek aan.
                                </p>
                            )}
                            {recentProjectWeeks.map((week) => (
                                <Link
                                    key={week.id}
                                    href={route('teacher.project-weeks.show', week.id)}
                                    className="flex items-center justify-between rounded-xl border border-[#ececec] px-4 py-3 hover:bg-[#fafafa]"
                                >
                                    <div>
                                        <p className="font-semibold">{week.name}</p>
                                        <p className="text-sm text-[#6b7280]">
                                            {week.start_date} - {week.end_date} · {week.assignments_count} opdrachten
                                        </p>
                                    </div>
                                    <span className={`rounded-full px-3 py-1 text-xs font-medium ${week.is_published ? 'bg-[#f8f0c8] text-[#6f5a00]' : 'bg-[#ececf1] text-[#555]'}`}>
                                        {week.is_published ? 'active' : 'open'}
                                    </span>
                                </Link>
                            ))}
                        </div>
                    </CardContent>
                </Card>
            </div>
        </TeacherLayout>
    );
}
