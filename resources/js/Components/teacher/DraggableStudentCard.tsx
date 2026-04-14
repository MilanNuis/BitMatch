import { useDraggable } from '@dnd-kit/core';
import { CSS } from '@dnd-kit/utilities';

type DraggableStudentCardProps = {
    id: string;
    name: string;
    email: string;
    className?: string;
    developerType?: string | null;
};

export default function DraggableStudentCard({
    id,
    name,
    email,
    className,
    developerType,
}: DraggableStudentCardProps) {
    const { attributes, listeners, setNodeRef, transform, isDragging } = useDraggable({ id });

    return (
        <div
            ref={setNodeRef}
            style={{ transform: CSS.Translate.toString(transform) }}
            className={`rounded-lg border border-[#e7e7e7] bg-white p-3 text-sm shadow-sm ${isDragging ? 'opacity-50' : ''}`}
            {...listeners}
            {...attributes}
        >
            <p className="font-medium text-[#171717]">{name}</p>
            <p className="text-xs text-[#6b7280]">{email}</p>
            <p className="text-xs text-[#8a8a8a]">
                {className ? `${className}` : 'Geen klas'}
                {developerType ? ` · ${developerType}` : ''}
            </p>
        </div>
    );
}
