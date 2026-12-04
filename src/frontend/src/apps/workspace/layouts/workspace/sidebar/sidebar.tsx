import { Brand } from '@/shared/ui';
import { AccountMenu } from './account-menu';
import './styles.css';

interface SidebarProps {
    email: string | undefined;
    signingOut: boolean;
    signOutFailed: boolean;
    onSignOut: () => void;
    onNavigate?: () => void;
}

export function Sidebar({ email, signingOut, signOutFailed, onSignOut, onNavigate }: SidebarProps) {
    return (
        <div className="workspace-sidebar-content">
            <div className="workspace-sidebar-brand">
                <Brand to="/" inverted onClick={onNavigate} />
            </div>
            {email && (
                <AccountMenu
                    email={email}
                    signingOut={signingOut}
                    signOutFailed={signOutFailed}
                    onSignOut={onSignOut}
                />
            )}
        </div>
    );
}
