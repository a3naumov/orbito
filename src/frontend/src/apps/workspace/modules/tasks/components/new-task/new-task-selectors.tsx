import { SearchableTaskSelect } from './searchable-task-select';
import { Package, SquareCheck, Circle, UserRound, Equal } from 'lucide-react';
import {
    releaseOptions,
    taskTypeOptions,
    statusOptions,
    assigneeOptions,
    priorityOptions,
} from './options';
import { TaskSelect } from './task-select';
import { DueDatePicker } from './due-date-picker';
import './new-task-selectors.css';

export function NewTaskSelectors() {
    return (
        <div className="form-grid new-task-selectors">
            <SearchableTaskSelect
                label="Release"
                id="new-task-release"
                icon={Package}
                options={releaseOptions}
                initial="v1.8"
                placeholder="Find a release…"
            />
            <TaskSelect
                label="Task type"
                id="new-task-type"
                icon={SquareCheck}
                options={taskTypeOptions}
                initial="Task"
            />
            <TaskSelect
                label="Status"
                id="new-task-status"
                icon={Circle}
                options={statusOptions}
                initial="To do"
            />
            <SearchableTaskSelect
                label="Assignee"
                id="new-task-assignee"
                icon={UserRound}
                options={assigneeOptions}
                initial="unassigned"
                placeholder="Find an assignee…"
            />
            <TaskSelect
                label="Priority"
                id="new-task-priority"
                icon={Equal}
                options={priorityOptions}
                initial="Medium"
            />
            <DueDatePicker />
        </div>
    );
}
