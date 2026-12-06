import { NavLink } from 'react-router';
import type { CurrentUser } from '@/apps/workspace/shared/current-user';
import { Brand } from '@/shared/ui';
import { AccountMenu } from './account-menu';
import { sidebarNavigation } from './navigation';
import './styles.css';

interface SidebarProps {
    user: CurrentUser | undefined;
    signingOut: boolean;
    signOutFailed: boolean;
    onSignOut: () => void;
    onNavigate?: () => void;
}

export function Sidebar({ user, signingOut, signOutFailed, onSignOut, onNavigate }: SidebarProps) {
    return (
        <div className="workspace-sidebar-content">
            <div className="workspace-sidebar-brand">
                <Brand to="/" inverted onClick={onNavigate} />
            </div>
            <nav className="workspace-sidebar-navigation" aria-label={sidebarNavigation.label}>
                {sidebarNavigation.items.map(({ label, to, icon: Icon }) => (
                    <NavLink
                        key={to}
                        className="workspace-sidebar-link"
                        to={to}
                        onClick={onNavigate}
                    >
                        <Icon aria-hidden="true" />
                        {label}
                    </NavLink>
                ))}
            </nav>
            {user && (
                <AccountMenu
                    user={user}
                    signingOut={signingOut}
                    signOutFailed={signOutFailed}
                    onSignOut={onSignOut}
                    onNavigate={onNavigate}
                />
            )}
        </div>
    );
}
