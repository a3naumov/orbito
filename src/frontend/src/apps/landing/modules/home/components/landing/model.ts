export interface PreviewRelease {
    id: string;
    name: string;
    date: string;
    done: number;
    total: number;
}

export interface PreviewTask {
    key: string;
    title: string;
    status: string;
    priority: string;
    assignee: string;
    date: string;
    release?: string;
}
