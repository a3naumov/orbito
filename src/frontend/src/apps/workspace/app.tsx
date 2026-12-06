import { Suspense } from 'react';
import type { ReactNode } from 'react';
import { BrowserRouter, Navigate, Outlet, Route, Routes } from 'react-router';
import { AppLoading, WorkspaceShell } from './layouts';
import { authSession, SignInPage, SignUpPage, useAuthSession } from './modules/auth';
import { HomePage, NotFoundPage } from './modules/home';
import { ProfilePage, profilePath } from './modules/profile';
import {
    EditProjectPage,
    editProjectRoute,
    NewProjectPage,
    newProjectPath,
    ProjectsPage,
    projectsPath,
} from './modules/projects';
import { useCurrentUser } from './shared/current-user';
import { getErrorStatus, WorkspaceErrorScreen } from './shared/error-screen';

const signInPath = '/sign-in';
const signUpPath = '/sign-up';
const recoveryLinks = { projectsHref: projectsPath, signInHref: signInPath };

function renderWorkspace(content: ReactNode) {
    return <WorkspaceShell>{content}</WorkspaceShell>;
}

function renderProjectsError(error: unknown, retry: () => void, retrying: boolean) {
    return (
        <WorkspaceErrorScreen
            {...recoveryLinks}
            status={getErrorStatus(error)}
            onRetry={retry}
            retrying={retrying}
            onSwitchAccount={authSession.signOut}
        />
    );
}

function retrySession() {
    void authSession.restore();
}

function renderMissingProject() {
    return <WorkspaceErrorScreen {...recoveryLinks} status={404} />;
}

export default function App() {
    const session = useAuthSession();
    const user = useCurrentUser();

    if (session.status === 'checking') {
        return <AppLoading />;
    }

    const signedIn = session.status === 'authenticated';
    const sessionStatus =
        session.status === 'unavailable'
            ? getErrorStatus(session.error)
            : session.status === 'expired'
              ? 401
              : undefined;

    return (
        <BrowserRouter basename="/workspace/">
            {sessionStatus !== undefined ? (
                <WorkspaceErrorScreen
                    {...recoveryLinks}
                    status={sessionStatus}
                    onRetry={retrySession}
                    onNavigate={
                        session.status === 'expired'
                            ? authSession.acknowledgeExpiration
                            : retrySession
                    }
                    onSignIn={authSession.acknowledgeExpiration}
                    onSwitchAccount={authSession.signOut}
                />
            ) : (
                <Suspense fallback={<AppLoading />}>
                    <Routes>
                        <Route
                            element={signedIn ? <Outlet /> : <Navigate to={signInPath} replace />}
                        >
                            <Route index element={renderWorkspace(<HomePage />)} />
                            {user && (
                                <Route
                                    path={profilePath}
                                    element={renderWorkspace(<ProfilePage user={user} />)}
                                />
                            )}
                            <Route
                                path={projectsPath}
                                element={
                                    <ProjectsPage
                                        renderWorkspace={renderWorkspace}
                                        renderError={renderProjectsError}
                                    />
                                }
                            />
                            <Route
                                path={newProjectPath}
                                element={renderWorkspace(<NewProjectPage />)}
                            />
                            <Route
                                path={editProjectRoute}
                                element={
                                    <EditProjectPage
                                        renderWorkspace={renderWorkspace}
                                        renderError={renderProjectsError}
                                        renderNotFound={renderMissingProject}
                                    />
                                }
                            />
                            <Route path="*" element={<NotFoundPage {...recoveryLinks} />} />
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
            )}
        </BrowserRouter>
    );
}
