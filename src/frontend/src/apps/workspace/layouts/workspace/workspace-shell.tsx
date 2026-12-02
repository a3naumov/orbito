import { useState } from 'react';
import { useLocation, Link } from 'react-router';
import { getCrumbs } from './navigation';
import { Sidebar } from './sidebar';
import { Sheet, SheetTrigger, Button, SheetContent, SheetTitle } from '@/shared/ui';
import { Menu, Box, ChevronRight } from 'lucide-react';
import { HelpMenu } from './help-menu';
import { Notifications } from './notifications';
import './workspace.css';

export function WorkspaceShell({ children }: { children: React.ReactNode }) {
    const [mobileOpen, setMobileOpen] = useState(false);
    const { pathname } = useLocation();
    const crumbs = getCrumbs(pathname);

    return (
        <div className="workspace-shell">
            <aside className="workspace-sidebar">
                <Sidebar />
            </aside>
            <div className="workspace-main">
                <header className="workspace-topbar">
                    <div className="topbar-start">
                        <Sheet open={mobileOpen} onOpenChange={setMobileOpen}>
                            <SheetTrigger asChild>
                                <Button
                                    variant="ghost"
                                    size="icon-sm"
                                    className="icon-button mobile-navigation-trigger"
                                    aria-label="Open workspace navigation"
                                >
                                    <Menu />
                                </Button>
                            </SheetTrigger>
                            <SheetContent
                                side="left"
                                className="mobile-sidebar"
                                aria-describedby={undefined}
                            >
                                <SheetTitle className="sr-only">Workspace navigation</SheetTitle>
                                <Sidebar onNavigate={() => setMobileOpen(false)} />
                            </SheetContent>
                        </Sheet>
                        <nav className="breadcrumbs" aria-label="Breadcrumb">
                            {pathname.startsWith('/projects') && <Box aria-hidden="true" />}
                            <ol>
                                {crumbs.map(({ label, to }, index) => (
                                    <li key={label}>
                                        {index > 0 && <ChevronRight aria-hidden="true" />}
                                        {to ? (
                                            <Link to={to}>{label}</Link>
                                        ) : (
                                            <span
                                                aria-current={
                                                    index === crumbs.length - 1 ? 'page' : undefined
                                                }
                                            >
                                                {label}
                                            </span>
                                        )}
                                    </li>
                                ))}
                            </ol>
                        </nav>
                    </div>
                    <div className="workspace-utilities">
                        <HelpMenu />
                        <Notifications />
                    </div>
                </header>
                <main id="workspace-content" className="workspace-content">
                    {children}
                </main>
            </div>
        </div>
    );
}
