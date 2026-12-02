import { Panel, PanelHeading, ChoiceField } from '@/apps/workspace/shared/workspace-ui';
import {
    Table,
    TableHeader,
    TableRow,
    TableHead,
    TableBody,
    TableCell,
    IconTile,
    Badge,
    Button,
} from '@/shared/ui';
import { types } from './task-types';
import { Pencil } from 'lucide-react';

export function TaskTypesSettings() {
    return (
        <div className="workspace-split settings-split">
            <Panel className="task-types-table">
                <PanelHeading title="Task types" detail={<span className="count-pill">3</span>} />
                <Table aria-label="Task types">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Type</TableHead>
                            <TableHead>Description</TableHead>
                            <TableHead>
                                <span className="sr-only">Actions</span>
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {types.map(({ name, description, tone, icon }) => (
                            <TableRow key={name}>
                                <TableCell>
                                    <div className="task-type-name">
                                        <IconTile icon={icon} tone={tone} />
                                        <strong>{name}</strong>
                                        {name === 'Task' && (
                                            <Badge className="current-badge">Default</Badge>
                                        )}
                                    </div>
                                </TableCell>
                                <TableCell>{description}</TableCell>
                                <TableCell>
                                    <Button variant="outline" size="sm" aria-label={`Edit ${name}`}>
                                        <Pencil />
                                        Edit
                                    </Button>
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </Panel>
            <Panel>
                <PanelHeading title="Default task type" />
                <form
                    className="panel-body default-task-type"
                    onSubmit={(event) => event.preventDefault()}
                >
                    <p>Preselected when someone creates a task in Atlas.</p>
                    <ChoiceField
                        id="default-task-type"
                        label="Default task type"
                        options={types.map(({ name }) => name)}
                        initial="Task"
                    />
                    <Button type="submit" variant="outline" size="sm">
                        Save default
                    </Button>
                </form>
            </Panel>
        </div>
    );
}
