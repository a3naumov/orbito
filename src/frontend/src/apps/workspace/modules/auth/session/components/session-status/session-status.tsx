import { Button } from '@/shared/ui';
import './styles.css';

export function SessionStatus({ checking, onRetry }: { checking: boolean; onRetry: () => void }) {
    return (
        <main className="session-status">
            {checking ? (
                <p role="status">Checking your session…</p>
            ) : (
                <>
                    <p role="alert">We could not check your session. Try again to continue.</p>
                    <Button type="button" onClick={onRetry}>
                        Try again
                    </Button>
                </>
            )}
        </main>
    );
}
