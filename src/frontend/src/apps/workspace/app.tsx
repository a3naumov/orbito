import { Suspense } from 'react';
import { BrowserRouter, Route, Routes } from 'react-router';
import { SignInPage, SignUpPage } from './modules/auth';

const signInPath = '/sign-in';
const signUpPath = '/sign-up';

export default function App() {
    return (
        <BrowserRouter basename="/workspace/">
            <Suspense fallback={null}>
                <Routes>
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
