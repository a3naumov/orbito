import { Outlet } from 'react-router';
import './styles.css';

export function WorkspaceShell() {
    return (
        <div className="workspace-shell">
            <aside className="workspace-sidebar" />
            <main id="workspace-content" className="workspace-content">
                <Outlet />
            </main>
        </div>
    );
}
