export interface User {
    id: number;
    name: string;
    email: string;
    student_number: string;
    developer_type?: string | null;
    onboarding_completed_at?: string | null;
    is_teacher?: boolean;
    class_id?: number | null;
    email_verified_at?: string;
}

export type PageProps<
    T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
    auth: {
        user: User;
    };
};
