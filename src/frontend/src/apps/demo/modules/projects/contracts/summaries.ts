export interface ReleaseSummary {
    id: string;
    name: string;
    status: string;
    date: string;
    total: number;
    done: number;
}

export interface TaskSummary {
    key: string;
    title: string;
    status: string;
}
