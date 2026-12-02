import { Suspense, useEffect, useState } from 'react';
import { Navigate, Outlet, useLocation, useRoutes } from 'react-router';
import { WorkspaceShell } from '../layouts';
import { createAuthRoutes } from '../modules/auth';
import { createProfileRoutes } from '../modules/profile';
import { createProjectsRoutes } from '../modules/projects';
import { createSettingsRoutes } from '../modules/settings';
import {
    createTasksRoutes,
    NewTaskDialog,
    openWork,
    releases,
    TaskDrawer,
    tasks,
    type Task,
} from '../modules/tasks';
import { routes } from '../navigation';

const authPreviewTasks = tasks.filter((task) => task.release === 'v1.8');

export function WorkspaceRouter() {
    const [newTaskOpen, setNewTaskOpen] = useState(false);
    const [task, setTask] = useState<Task | null>(null);
    const location = useLocation();
    const openNewTask = () => setNewTaskOpen(true);

    useEffect(() => {
        if (location.hash) {
            document.getElementById(location.hash.slice(1))?.scrollIntoView();
        } else {
            window.scrollTo(0, 0);
        }
    }, [location]);

    const content = useRoutes([
        ...createAuthRoutes({
            homeHref: routes.landing,
            signInHref: routes.signIn,
            signUpHref: routes.signUp,
            demoHref: routes.structure,
            tasks: authPreviewTasks,
        }),
        {
            element: (
                <WorkspaceShell>
                    <Suspense fallback={null}>
                        <Outlet />
                    </Suspense>
                </WorkspaceShell>
            ),
            children: [
                ...createProjectsRoutes({
                    releases,
                    tasks: openWork,
                    taskHref: routes.task,
                    boardHref: routes.board,
                    structureHref: routes.structure,
                    onNewTask: openNewTask,
                    onSelectTask: (key) => {
                        const match = tasks.find((item) => item.key === key);
                        if (match) setTask(match);
                    },
                }),
                ...createTasksRoutes({
                    onNewTask: openNewTask,
                    onTask: setTask,
                    search: location.search,
                }),
                ...createSettingsRoutes(),
                ...createProfileRoutes(routes.overview),
            ],
        },
        { path: '*', element: <Navigate replace to={routes.structure} /> },
    ]);

    return (
        <>
            {content}
            <NewTaskDialog open={newTaskOpen} onOpenChange={setNewTaskOpen} />
            <TaskDrawer task={task} taskHref={routes.task} onClose={() => setTask(null)} />
        </>
    );
}
