import { createElement } from 'react';
import type { RouteObject } from 'react-router';
import type { TasksIntegration } from '../contracts';
import { featuredTask } from '../demo';
import { BoardPage, MyTasksPage, StructurePage, TaskViewPage } from '../pages';

const atlas = '/projects/atlas';

export const taskPaths = {
    structure: `${atlas}/structure`,
    board: `${atlas}/board`,
    myTasks: '/my-tasks',
    details: `${atlas}/tasks/${featuredTask.key}`,
};

export function createTasksRoutes({ search, ...actions }: TasksIntegration): RouteObject[] {
    return [
        {
            path: taskPaths.structure,
            element: createElement(StructurePage, {
                ...actions,
                key: search,
                taskHref: taskPaths.details,
                releaseFocus: new URLSearchParams(search).get('release'),
            }),
        },
        { path: taskPaths.board, element: createElement(BoardPage, actions) },
        { path: taskPaths.myTasks, element: createElement(MyTasksPage, actions) },
        {
            path: `${atlas}/tasks/:taskKey`,
            element: createElement(TaskViewPage, {
                task: featuredTask,
                structureHref: taskPaths.structure,
            }),
        },
    ];
}
