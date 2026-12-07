import { Menu } from 'lucide-react';
import { useState } from 'react';
import type { PropsWithChildren } from 'react';
import { authSession } from '@/apps/workspace/modules/auth';
import { Breadcrumbs } from '@/apps/workspace/shared/breadcrumbs';
import { useCurrentUser } from '@/apps/workspace/shared/current-user';
import { Button, Sheet, SheetContent, SheetTitle, SheetTrigger } from '@/shared/ui';
import { breadcrumbRoutes } from './breadcrumb-routes';
import { Sidebar } from './sidebar';
import './styles.css';

export function WorkspaceShell({ children }: PropsWithChildren) {
    const user = useCurrentUser();
    const [mobileOpen, setMobileOpen] = useState(false);
    const [signOutState, setSignOutState] = useState<'idle' | 'pending' | 'failed'>('idle');

    async function signOut() {
        setSignOutState('pending');

        try {
            await authSession.signOut();
            setSignOutState('idle');
        } catch {
            setSignOutState('failed');
        }
    }

    const sidebarProps = {
        user,
        signingOut: signOutState === 'pending',
        signOutFailed: signOutState === 'failed',
        onSignOut: () => {
            void signOut();
        },
    };

    return (
        <div className="workspace-shell">
            <aside className="workspace-sidebar">
                <Sidebar {...sidebarProps} />
            </aside>
            <header className="workspace-mobile-header">
                <Sheet open={mobileOpen} onOpenChange={setMobileOpen}>
                    <SheetTrigger asChild>
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            aria-label="Open workspace navigation"
                        >
                            <Menu aria-hidden="true" />
                        </Button>
                    </SheetTrigger>
                    <SheetContent
                        side="left"
                        className="workspace-mobile-sidebar"
                        aria-describedby={undefined}
                    >
                        <SheetTitle className="sr-only">Workspace navigation</SheetTitle>
                        <Sidebar {...sidebarProps} onNavigate={() => setMobileOpen(false)} />
                    </SheetContent>
                </Sheet>
            </header>
            <main id="workspace-content" className="workspace-content">
                <Breadcrumbs routes={breadcrumbRoutes} />
                {children}
            </main>
        </div>
    );
}
