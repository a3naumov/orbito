import { Button } from '@/shared/ui';
import { ArrowRight } from 'lucide-react';
import './styles.css';

export function GetStarted({ href }: { href: string }) {
    return (
        <Button asChild className="get-started">
            <a href={href}>
                Get started
                <ArrowRight />
            </a>
        </Button>
    );
}
