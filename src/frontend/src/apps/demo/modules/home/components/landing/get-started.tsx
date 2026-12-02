import { Link } from 'react-router';
import { Button } from '@/shared/ui';
import { ArrowRight } from 'lucide-react';

export function GetStarted({ to }: { to: string }) {
    return (
        <Button asChild className="get-started">
            <Link to={to}>
                Get started
                <ArrowRight />
            </Link>
        </Button>
    );
}
