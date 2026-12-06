import { Link } from 'react-router';
import { Button } from '@/shared/ui';

export function NotFoundPage() {
    return (
        <section className="grid justify-items-start gap-4">
            <h1 className="text-2xl font-semibold">Page not found</h1>
            <Button asChild variant="outline">
                <Link to="/">Back to Workspace</Link>
            </Button>
        </section>
    );
}
