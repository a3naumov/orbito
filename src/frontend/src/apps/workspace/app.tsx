import { Suspense } from 'react';
import { BrowserRouter } from 'react-router';
import { WorkspaceRouter } from './router';

export default function App() {
    return (
        <BrowserRouter basename="/app">
            <Suspense fallback={null}>
                <WorkspaceRouter />
            </Suspense>
        </BrowserRouter>
    );
}
