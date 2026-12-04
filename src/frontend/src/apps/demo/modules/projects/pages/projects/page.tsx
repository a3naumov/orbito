import { useState } from 'react';
import { projects } from '../../demo';
import {
    PageHeader,
    SearchField,
    OptionMenu,
    ProjectMark,
    Person,
} from '@/apps/demo/shared/workspace-ui';
import {
    Button,
    Tabs,
    TabsList,
    TabsTrigger,
    TabsContent,
    Table,
    TableHeader,
    TableRow,
    TableHead,
    TableBody,
    TableCell,
    Badge,
    StatusBadge,
} from '@/shared/ui';
import { Plus, ListFilter, ArrowUpDown, Star, ArrowUpRight } from 'lucide-react';
import { Link } from 'react-router';
import '../../assets/projects.css';

export function AllProjectsPage({ projectHref }: { projectHref: string }) {
    const [view, setView] = useState('all');
    const [query, setQuery] = useState('');
    const [sort, setSort] = useState('Name');
    const [status, setStatus] = useState('All statuses');
    const [stars, setStars] = useState<string[]>(['Atlas']);
    const filtered = projects.filter(
        (project) =>
            (view === 'all' || stars.includes(project.name)) &&
            status !== 'Archived' &&
            `${project.name} ${project.key}`.toLowerCase().includes(query.toLowerCase().trim()),
    );

    if (sort === 'Key') {
        filtered.sort((left, right) => left.key.localeCompare(right.key));
    }

    return (
        <>
            <PageHeader
                title="All projects"
                description="3 projects in Orbit Studio"
                action={
                    <Button className="primary-action">
                        <Plus />
                        New project
                    </Button>
                }
            />
            <Tabs className="view-tabs" value={view} onValueChange={setView}>
                <TabsList variant="line" className="workspace-tabs" aria-label="Project views">
                    <TabsTrigger value="all">
                        All projects<span>3</span>
                    </TabsTrigger>
                    <TabsTrigger value="starred">
                        Starred<span>{stars.length}</span>
                    </TabsTrigger>
                </TabsList>
                <TabsContent value={view}>
                    <div className="workspace-toolbar">
                        <SearchField
                            placeholder="Search by name or key…"
                            value={query}
                            onChange={setQuery}
                            shortcut
                        />
                        <OptionMenu
                            label={status === 'All statuses' ? 'Status' : status}
                            options={['All statuses', 'Active', 'Archived']}
                            value={status}
                            onChange={setStatus}
                            icon={ListFilter}
                        />
                        <div className="toolbar-end">
                            <OptionMenu
                                label={`Sort: ${sort}`}
                                options={['Name', 'Key']}
                                value={sort}
                                onChange={setSort}
                                icon={ArrowUpDown}
                            />
                        </div>
                    </div>
                    <div className="table-panel project-table">
                        <Table aria-label="Projects">
                            <TableHeader>
                                <TableRow>
                                    <TableHead>
                                        <span className="sr-only">Star</span>
                                    </TableHead>
                                    {['Project', 'Key', 'Lead', 'Status'].map((item) => (
                                        <TableHead key={item}>{item}</TableHead>
                                    ))}
                                    <TableHead>
                                        <span className="sr-only">Actions</span>
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {filtered.map((project) => (
                                    <TableRow key={project.key}>
                                        <TableCell>
                                            <Button
                                                variant="ghost"
                                                size="icon-sm"
                                                className="project-star icon-button"
                                                aria-label={`Star ${project.name}`}
                                                aria-pressed={stars.includes(project.name)}
                                                onClick={() =>
                                                    setStars((previous) =>
                                                        previous.includes(project.name)
                                                            ? previous.filter(
                                                                  (name) => name !== project.name,
                                                              )
                                                            : [...previous, project.name],
                                                    )
                                                }
                                            >
                                                <Star />
                                            </Button>
                                        </TableCell>
                                        <TableCell>
                                            <div className="project-identity">
                                                <ProjectMark tone={project.tone} />
                                                <div>
                                                    <strong>{project.name}</strong>
                                                    {project.name === 'Atlas' && (
                                                        <Badge className="current-badge">
                                                            Current
                                                        </Badge>
                                                    )}
                                                    <p>{project.description}</p>
                                                </div>
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            <span className="project-key">{project.key}</span>
                                        </TableCell>
                                        <TableCell>
                                            <Person name={project.lead} />
                                        </TableCell>
                                        <TableCell>
                                            <StatusBadge status="Active" />
                                        </TableCell>
                                        <TableCell>
                                            {project.name === 'Atlas' ? (
                                                <Link to={projectHref} className="table-link">
                                                    Open project <ArrowUpRight />
                                                </Link>
                                            ) : (
                                                <span className="table-link" aria-disabled="true">
                                                    Open project <ArrowUpRight />
                                                </span>
                                            )}
                                        </TableCell>
                                    </TableRow>
                                ))}
                                {!filtered.length && (
                                    <TableRow>
                                        <TableCell colSpan={6} className="empty-state">
                                            No matching projects
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>
                        <div className="table-footer">
                            {filtered.length} {filtered.length === 1 ? 'project' : 'projects'}
                        </div>
                    </div>
                </TabsContent>
            </Tabs>
        </>
    );
}
