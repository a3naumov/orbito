import { Button } from '@/shared/ui';
import './styles.css';

export function SessionStatus({ onRetry }: { onRetry: () => void }) {
    return (
        <main className="session-status">
            <p role="alert">We could not check your session. Try again to continue.</p>
            <Button type="button" onClick={onRetry}>
                Try again
            </Button>
        </main>
    );
}
