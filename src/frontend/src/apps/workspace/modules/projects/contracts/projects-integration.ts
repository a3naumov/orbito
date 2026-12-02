import type { ReleaseSummary, TaskSummary } from './summaries';

export interface ProjectsIntegration {
    releases: readonly ReleaseSummary[];
    tasks: readonly TaskSummary[];
    taskHref: string;
    boardHref: string;
    structureHref: string;
    onNewTask: () => void;
    onSelectTask: (key: string) => void;
}
