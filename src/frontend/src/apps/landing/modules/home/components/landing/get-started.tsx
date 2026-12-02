import { Button } from '@/shared/ui';
import { ArrowRight } from 'lucide-react';

export function GetStarted({ to }: { to: string }) {
    return (
        <Button asChild className="get-started">
            <a href={to}>
                Get started
                <ArrowRight />
            </a>
        </Button>
    );
}
