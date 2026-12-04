import { useEffect } from 'react';
import { useLocation, useRoutes } from 'react-router';
import { createAuthRoutes } from '../modules/auth';
import { createHomeRoutes } from '../modules/home';
import { tasks } from '../modules/tasks';
import { routes } from '../navigation';
import { WorkspaceRouter } from './workspace-router';

const authPreviewTasks = tasks.filter((task) => task.release === 'v1.8');

export function DemoRouter() {
    const location = useLocation();

    useEffect(() => {
        if (!location.hash) {
            window.scrollTo(0, 0);
        }
    }, [location]);

    return useRoutes([
        ...createHomeRoutes({ signInHref: routes.signIn, signUpHref: routes.signUp }),
        ...createAuthRoutes({
            homeHref: routes.landing,
            signInHref: routes.signIn,
            signUpHref: routes.signUp,
            demoHref: routes.structure,
            tasks: authPreviewTasks,
        }),
        { path: '*', element: <WorkspaceRouter /> },
    ]);
}
