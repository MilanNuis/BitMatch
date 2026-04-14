import { useDroppable } from '@dnd-kit/core';
import DraggableStudentCard from './DraggableStudentCard';

type Member = {
    user_id: number;
    name: string | null;
    email: string | null;
    developer_type: string | null;
    class_name?: string | null;
};

type DroppableGroupColumnProps = {
    groupId: number;
    name: string;
    assignmentName?: string | null;
    members: Member[];
    maxStudents?: number | null;
};

export default function DroppableGroupColumn({
    groupId,
    name,
    assignmentName,
    members,
    maxStudents,
}: DroppableGroupColumnProps) {
    const { setNodeRef, isOver } = useDroppable({
        id: `group-${groupId}`,
    });

    const isFull = maxStudents !== null && maxStudents !== undefined && members.length >= maxStudents;

    return (
        <div
            ref={setNodeRef}
            className={`rounded-xl border p-4 ${isOver ? 'border-[#f4c400] bg-[#fffdf5]' : 'border-[#e5e5e5] bg-white'}`}
        >
            <div className="mb-3">
                <p className="font-semibold text-[#171717]">{name}</p>
                <p className="text-xs text-[#6b7280]">{assignmentName ?? 'Geen opdracht'}</p>
                <p className={`text-xs ${isFull ? 'text-red-600' : 'text-[#6b7280]'}`}>
                    Capaciteit: {members.length}
                    {maxStudents ? `/${maxStudents}` : ''}
                </p>
            </div>
            <div className="space-y-2">
                {members.map((member) => (
                    <DraggableStudentCard
                        key={`${groupId}-${member.user_id}`}
                        id={`student-${member.user_id}`}
                        name={member.name ?? 'Onbekend'}
                        email={member.email ?? '-'}
                        className={member.class_name ?? undefined}
                        developerType={member.developer_type}
                    />
                ))}
                {members.length === 0 && (
                    <p className="rounded-lg border border-dashed border-[#d9d9d9] px-3 py-4 text-center text-xs text-[#8a8a8a]">
                        Sleep studenten hierheen
                    </p>
                )}
            </div>
        </div>
    );
}
