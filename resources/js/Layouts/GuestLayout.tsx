import ApplicationLogo from '@/Components/ApplicationLogo';
import { Link } from '@inertiajs/react';
import { PropsWithChildren } from 'react';

export default function Guest({ children }: PropsWithChildren) {
    return (
        <div className="bitmatch-shell">
            <div className="bitmatch-center">
                <Link href="/" className="mb-6 inline-flex items-center">
                    <ApplicationLogo className="h-10 w-10 fill-current text-[#f4c400]" />
                </Link>

                <div className="bitmatch-card max-w-xl">{children}</div>
            </div>
        </div>
    );
}
