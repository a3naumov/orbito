import { Panel, PanelHeading, RowActions } from '@/apps/workspace/shared/workspace-ui';
import {
    Button,
    IconTile,
    Table,
    TableHeader,
    TableRow,
    TableHead,
    TableBody,
    TableCell,
    StatusBadge,
} from '@/shared/ui';
import { Plus, ArrowRight, Pencil } from 'lucide-react';
import { workflow } from './workflow';

export function WorkflowSettings() {
    return (
        <div className="panel-stack">
            <Panel>
                <PanelHeading
                    title="Default workflow"
                    action={
                        <Button variant="outline" size="sm">
                            <Plus />
                            Add status
                        </Button>
                    }
                />
                <div className="panel-body workflow-body">
                    <p>DEFAULT PATH</p>
                    <div className="workflow-path">
                        {workflow.map(({ name, detail, tone, icon }, index) => (
                            <div className="workflow-card" key={name}>
                                {index > 0 && <ArrowRight className="workflow-arrow" />}
                                <IconTile icon={icon} tone={tone} />
                                <div>
                                    <strong>{name}</strong>
                                    <small>{detail}</small>
                                </div>
                                <RowActions
                                    label={`Actions for ${name}`}
                                    actions={[{ label: 'Edit status', icon: Pencil }]}
                                />
                            </div>
                        ))}
                    </div>
                </div>
            </Panel>
            <Panel className="workflow-transitions">
                <PanelHeading
                    title="Transitions"
                    action={
                        <Button variant="outline" size="sm">
                            <Plus />
                            Add transition
                        </Button>
                    }
                />
                <Table aria-label="Workflow transitions">
                    <TableHeader>
                        <TableRow>
                            <TableHead>From</TableHead>
                            <TableHead>Allowed next statuses</TableHead>
                            <TableHead>
                                <span className="sr-only">Actions</span>
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {workflow.map(({ name, next }) => (
                            <TableRow key={name}>
                                <TableCell>
                                    <StatusBadge status={name} />
                                </TableCell>
                                <TableCell>
                                    <div className="transition-statuses">
                                        {next.map((status) => (
                                            <StatusBadge key={status} status={status} />
                                        ))}
                                    </div>
                                </TableCell>
                                <TableCell>
                                    <Button
                                        variant="ghost"
                                        size="icon-sm"
                                        className="icon-button"
                                        aria-label={`Edit transition from ${name}`}
                                    >
                                        <Pencil />
                                    </Button>
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </Panel>
        </div>
    );
}
