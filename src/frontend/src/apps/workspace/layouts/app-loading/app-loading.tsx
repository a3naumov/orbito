import { LoaderCircle, Orbit } from 'lucide-react';
import './styles.css';

export function AppLoading() {
    return (
        <main className="app-loading">
            <div className="app-loading-content">
                <div className="app-loading-brand" aria-hidden="true">
                    <span className="app-loading-mark">
                        <Orbit />
                    </span>
                    <span>orbito</span>
                </div>
                <p className="app-loading-status" role="status">
                    <LoaderCircle className="motion-safe:animate-spin" aria-hidden="true" />
                    Loading Orbito…
                </p>
            </div>
        </main>
    );
}
