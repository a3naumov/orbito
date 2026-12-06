import { ArrowLeft, ArrowRight, LogIn, RefreshCw } from 'lucide-react';
import { useState } from 'react';
import { Link, useLocation, useNavigate } from 'react-router';
import { Brand, Button } from '@/shared/ui';
import type { ErrorStatus } from '../../contracts';
import { errorVariants } from './error-variants';
import type { RecoveryAction } from './error-variants';
import './styles.css';

interface WorkspaceErrorScreenProps {
    status: ErrorStatus;
    projectsHref: string;
    signInHref: string;
    retrying?: boolean;
    onRetry?: () => void;
    onNavigate?: () => void;
    onSignIn?: () => void;
    onSwitchAccount?: () => Promise<void>;
}

export function WorkspaceErrorScreen({
    status,
    projectsHref,
    signInHref,
    retrying,
    onRetry,
    onNavigate,
    onSignIn,
    onSwitchAccount,
}: WorkspaceErrorScreenProps) {
    const { icon: Icon, title, description, actions } = errorVariants[status];
    const navigate = useNavigate();
    const location = useLocation();
    const [switchState, setSwitchState] = useState<'idle' | 'pending' | 'failed'>('idle');

    function goBack() {
        if (location.key === 'default') {
            void navigate('/', { replace: true });
            onNavigate?.();

            return;
        }

        void navigate(-1);
    }

    async function switchAccount() {
        setSwitchState('pending');

        try {
            await onSwitchAccount?.();
            setSwitchState('idle');
        } catch {
            setSwitchState('failed');
        }
    }

    function renderAction(action: RecoveryAction, index: number) {
        const variant = index === 0 ? 'default' : 'outline';

        switch (action) {
            case 'projects':
                return (
                    <Button key={action} variant={variant} asChild>
                        <Link
                            to={projectsHref}
                            onClick={
                                onNavigate ??
                                (location.pathname === projectsHref && !location.search
                                    ? onRetry
                                    : undefined)
                            }
                        >
                            <ArrowRight aria-hidden="true" />
                            Go to projects
                        </Link>
                    </Button>
                );
            case 'sign-in':
                return (
                    <Button key={action} variant={variant} asChild>
                        <Link to={signInHref} onClick={onSignIn} replace>
                            <LogIn aria-hidden="true" />
                            Sign in
                        </Link>
                    </Button>
                );
            case 'back':
                return (
                    <Button key={action} type="button" variant={variant} onClick={goBack}>
                        <ArrowLeft aria-hidden="true" />
                        Go back
                    </Button>
                );
            case 'retry':
                return (
                    <Button
                        key={action}
                        type="button"
                        variant={variant}
                        onClick={onRetry}
                        disabled={retrying}
                    >
                        <RefreshCw aria-hidden="true" />
                        Try again
                    </Button>
                );
            case 'switch-account':
                return (
                    <Button
                        key={action}
                        type="button"
                        variant={variant}
                        disabled={switchState === 'pending'}
                        onClick={() => {
                            void switchAccount();
                        }}
                    >
                        Sign in with another account
                    </Button>
                );
        }

        return null;
    }

    return (
        <div className="workspace-error">
            <header className="workspace-error-header">
                <Brand to="/" onClick={onNavigate} />
            </header>
            <main className="workspace-error-stage" aria-labelledby="workspace-error-title">
                <div className="workspace-error-layout">
                    <div
                        className="workspace-error-code"
                        data-offline={status === 'offline'}
                        aria-hidden="true"
                    >
                        <span className="workspace-error-icon">
                            <Icon />
                        </span>
                        <div className="workspace-error-identifier">
                            <strong>{status === 'offline' ? 'OFFLINE' : status}</strong>
                            <span>{status === 'offline' ? 'NETWORK STATUS' : 'HTTP STATUS'}</span>
                        </div>
                    </div>
                    <div className="workspace-error-content">
                        <h1 id="workspace-error-title">{title}</h1>
                        <p role="alert">{description}</p>
                        <div className="workspace-error-actions">
                            {actions.map((action, index) => action && renderAction(action, index))}
                        </div>
                        {switchState === 'failed' && (
                            <p className="workspace-error-feedback" role="alert">
                                We could not sign you out. Try again.
                            </p>
                        )}
                    </div>
                </div>
            </main>
        </div>
    );
}
