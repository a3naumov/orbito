import { useLocation, Link, NavLink } from 'react-router';
import { routes } from '../../navigation';
import { Brand } from '@/shared/ui';
import { globalLinks, projectLinks } from './navigation';
import { ProjectSwitcher } from './project-switcher';
import { Settings } from 'lucide-react';
import { AccountMenu } from './account-menu';

export function Sidebar({ onNavigate }: { onNavigate?: () => void }) {
    const { pathname } = useLocation();
    const structure = pathname === routes.structure;

    return (
        <div className="sidebar-content">
            <div className="sidebar-brand">
                <Brand to={routes.landing} inverted />
            </div>
            <nav className="sidebar-navigation" aria-label="Workspace">
                <div className="sidebar-links">
                    {globalLinks
                        .filter(({ label }) => !structure || label !== 'Projects')
                        .map(({ label, to, icon: Icon }) =>
                            label === 'Home' ? (
                                <Link
                                    key={label}
                                    className="sidebar-link"
                                    to={to}
                                    onClick={onNavigate}
                                >
                                    <Icon />
                                    {label}
                                </Link>
                            ) : (
                                <NavLink
                                    key={label}
                                    className="sidebar-link"
                                    to={to}
                                    onClick={onNavigate}
                                    end
                                >
                                    <Icon />
                                    {label}
                                </NavLink>
                            ),
                        )}
                </div>
                <div className="sidebar-project">
                    <span className="project-label">PROJECT</span>
                    <ProjectSwitcher {...(onNavigate && { onNavigate })} />
                    <div className="sidebar-links">
                        {projectLinks.map(({ label, to, icon: Icon }) => (
                            <NavLink
                                key={label}
                                className="sidebar-link"
                                to={to}
                                onClick={onNavigate}
                                data-current={label === 'Structure' && pathname === routes.task}
                            >
                                <Icon />
                                {label}
                            </NavLink>
                        ))}
                    </div>
                </div>
            </nav>
            <div className="sidebar-preferences">
                <NavLink className="sidebar-link" to={routes.settings.general} onClick={onNavigate}>
                    <Settings />
                    Project settings
                </NavLink>
            </div>
            <AccountMenu {...(onNavigate && { onNavigate })} />
        </div>
    );
}
