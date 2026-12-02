import { Suspense } from 'react';
import { BrowserRouter } from 'react-router';
import { DemoRouter } from './router';

export default function App() {
    return (
        <BrowserRouter basename="/demo/">
            <Suspense fallback={null}>
                <DemoRouter />
            </Suspense>
        </BrowserRouter>
    );
}
