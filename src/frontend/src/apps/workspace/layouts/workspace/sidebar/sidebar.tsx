import { Box } from 'lucide-react';
import { NavLink } from 'react-router';
import { Brand } from '@/shared/ui';
import { AccountMenu } from './account-menu';
import './styles.css';

interface SidebarProps {
    projectsHref: string;
    email: string | undefined;
    signingOut: boolean;
    signOutFailed: boolean;
    onSignOut: () => void;
    onNavigate?: () => void;
}

export function Sidebar({
    projectsHref,
    email,
    signingOut,
    signOutFailed,
    onSignOut,
    onNavigate,
}: SidebarProps) {
    return (
        <div className="workspace-sidebar-content">
            <div className="workspace-sidebar-brand">
                <Brand to="/" inverted onClick={onNavigate} />
            </div>
            <nav className="workspace-sidebar-navigation" aria-label="Workspace">
                <NavLink className="workspace-sidebar-link" to={projectsHref} onClick={onNavigate}>
                    <Box aria-hidden="true" />
                    Projects
                </NavLink>
            </nav>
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
