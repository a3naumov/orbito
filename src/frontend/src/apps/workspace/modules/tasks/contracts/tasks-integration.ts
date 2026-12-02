import type { Task } from '../demo';

export interface TasksIntegration {
    onNewTask: () => void;
    onTask: (task: Task) => void;
    search: string;
}
