import { Suspense } from 'react';
import { BrowserRouter, Route, Routes } from 'react-router';
import { WorkspaceShell } from './layouts';
import { SignInPage, SignUpPage } from './modules/auth';
import { HomePage } from './modules/home';

const signInPath = '/sign-in';
const signUpPath = '/sign-up';

export default function App() {
    return (
        <BrowserRouter basename="/workspace/">
            <Suspense fallback={null}>
                <Routes>
                    <Route element={<WorkspaceShell />}>
                        <Route index element={<HomePage />} />
                    </Route>
                    <Route
                        path={signInPath}
                        element={<SignInPage homeHref="/" alternateHref={signUpPath} />}
                    />
                    <Route
                        path={signUpPath}
                        element={<SignUpPage homeHref="/" alternateHref={signInPath} />}
                    />
                </Routes>
            </Suspense>
        </BrowserRouter>
    );
}
