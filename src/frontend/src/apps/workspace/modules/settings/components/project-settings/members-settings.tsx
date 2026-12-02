import { useState } from 'react';
import { members } from './members';
import {
    Panel,
    PanelHeading,
    SearchField,
    OptionMenu,
    PersonAvatar,
    ChoiceField,
    RowActions,
} from '@/apps/workspace/shared/workspace-ui';
import { ListFilter, Pencil } from 'lucide-react';
import {
    Table,
    TableHeader,
    TableRow,
    TableHead,
    TableBody,
    TableCell,
    Badge,
    StatusBadge,
} from '@/shared/ui';

export function MembersSettings() {
    const [query, setQuery] = useState('');
    const [role, setRole] = useState('All roles');
    const visible = members.filter(
        (member) =>
            (role === 'All roles' || role === member.role) &&
            `${member.name} ${member.email}@orbitstudio.example`
                .toLowerCase()
                .includes(query.trim().toLowerCase()),
    );

    return (
        <Panel className="settings-members">
            <PanelHeading
                title="Project members"
                detail={<span className="count-pill">5</span>}
                action={
                    <div className="settings-toolbar">
                        <SearchField
                            placeholder="Search members…"
                            value={query}
                            onChange={setQuery}
                        />
                        <OptionMenu
                            label={role}
                            options={['All roles', 'Admin', 'Member']}
                            value={role}
                            onChange={setRole}
                            icon={ListFilter}
                        />
                    </div>
                }
            />
            <Table aria-label="Project members">
                <TableHeader>
                    <TableRow>
                        <TableHead>Member</TableHead>
                        <TableHead>Role</TableHead>
                        <TableHead>Status</TableHead>
                        <TableHead>
                            <span className="sr-only">Actions</span>
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {visible.map((member) => (
                        <TableRow key={member.email}>
                            <TableCell>
                                <div className="member-identity">
                                    <PersonAvatar name={member.name} size="medium" />
                                    <div>
                                        <strong>{member.name}</strong>
                                        {member.role === 'Admin' && (
                                            <Badge className="current-badge">Project lead</Badge>
                                        )}
                                        <small>{member.email}@orbitstudio.example</small>
                                    </div>
                                </div>
                            </TableCell>
                            <TableCell>
                                {member.role === 'Admin' ? (
                                    'Admin'
                                ) : (
                                    <ChoiceField
                                        id={`role-${member.email}`}
                                        label={`Role for ${member.name}`}
                                        initial="Member"
                                        options={['Admin', 'Member']}
                                    />
                                )}
                            </TableCell>
                            <TableCell>
                                <StatusBadge status="Active" />
                            </TableCell>
                            <TableCell>
                                <RowActions
                                    label={`Actions for ${member.name}`}
                                    actions={[{ label: 'Edit role', icon: Pencil }]}
                                />
                            </TableCell>
                        </TableRow>
                    ))}
                    {!visible.length && (
                        <TableRow>
                            <TableCell colSpan={4} className="empty-state">
                                No matching members
                            </TableCell>
                        </TableRow>
                    )}
                </TableBody>
            </Table>
            <div className="table-footer">
                {visible.length} {visible.length === 1 ? 'member' : 'members'}
            </div>
        </Panel>
    );
}
