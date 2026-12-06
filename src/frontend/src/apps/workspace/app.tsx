import { Suspense } from 'react';
import { BrowserRouter, Navigate, Outlet, Route, Routes } from 'react-router';
import { AppLoading, WorkspaceShell } from './layouts';
import { authSession, SessionStatus, SignInPage, SignUpPage, useAuthSession } from './modules/auth';
import { HomePage, NotFoundPage } from './modules/home';
import { ProjectsPage, projectsPath } from './modules/projects';

const signInPath = '/sign-in';
const signUpPath = '/sign-up';

export default function App() {
    const session = useAuthSession();

    if (session.status === 'checking') {
        return <AppLoading />;
    }

    if (session.status === 'unavailable') {
        return (
            <SessionStatus
                onRetry={() => {
                    void authSession.restore();
                }}
            />
        );
    }

    const signedIn = session.status === 'authenticated';

    return (
        <BrowserRouter basename="/workspace/">
            <Suspense fallback={<AppLoading />}>
                <Routes>
                    <Route
                        element={
                            signedIn ? (
                                <WorkspaceShell projectsHref={projectsPath} />
                            ) : (
                                <Navigate to={signInPath} replace />
                            )
                        }
                    >
                        <Route index element={<HomePage />} />
                        <Route path={projectsPath} element={<ProjectsPage />} />
                        <Route path="*" element={<NotFoundPage />} />
                    </Route>
                    <Route element={signedIn ? <Navigate to="/" replace /> : <Outlet />}>
                        <Route
                            path={signInPath}
                            element={<SignInPage homeHref="/" alternateHref={signUpPath} />}
                        />
                        <Route
                            path={signUpPath}
                            element={<SignUpPage homeHref="/" alternateHref={signInPath} />}
                        />
                    </Route>
                </Routes>
            </Suspense>
        </BrowserRouter>
    );
}
