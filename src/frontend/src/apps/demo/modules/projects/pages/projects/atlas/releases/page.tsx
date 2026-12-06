import { TablePagination } from '@/shared/pagination';
import type { ReleaseSummary } from '../../../../contracts';
import { additionalReleases } from '../../../../demo';
import { useTablePagination } from '../../../../hooks';
import { useState } from 'react';
import { PageHeader, SearchField, OptionMenu, Panel } from '@/apps/demo/shared/workspace-ui';
import {
    Button,
    Table,
    TableHeader,
    TableRow,
    TableHead,
    TableBody,
    TableCell,
    IconTile,
    StatusBadge,
    Meter,
} from '@/shared/ui';
import {
    Plus,
    ListFilter,
    ArrowUpDown,
    Rocket,
    CalendarDays,
    ArrowUpRight,
    Folder,
    ChevronRight,
} from 'lucide-react';
import { Link } from 'react-router';
import '../../../../assets/projects.css';

export function ReleasesPage({
    releases,
    structureHref,
}: {
    releases: readonly ReleaseSummary[];
    structureHref: string;
}) {
    const [query, setQuery] = useState('');
    const [status, setStatus] = useState('All statuses');
    const [sort, setSort] = useState('Release date');
    const releaseList = [...releases, ...additionalReleases];
    const linkedReleaseIds = new Set(releases.map(({ id }) => id));
    const filtered = releaseList.filter(
        (release) =>
            (status === 'All statuses' || status === release.status) &&
            `${release.id} ${release.name}`.toLowerCase().includes(query.toLowerCase().trim()),
    );

    if (sort === 'Name') {
        filtered.sort((left, right) => left.name.localeCompare(right.name));
    }

    const pagination = useTablePagination(filtered);

    return (
        <>
            <PageHeader
                title="Releases"
                description={`Atlas · ${releaseList.length} releases`}
                action={
                    <Button className="primary-action">
                        <Plus />
                        New release
                    </Button>
                }
            />
            <div className="workspace-toolbar compact-toolbar">
                <SearchField
                    placeholder="Search releases…"
                    value={query}
                    onChange={(value) => {
                        setQuery(value);
                        pagination.setPage(1);
                    }}
                    shortcut
                />
                <OptionMenu
                    label={status === 'All statuses' ? 'Status' : status}
                    options={['All statuses', 'In progress', 'Planned']}
                    value={status}
                    onChange={(value) => {
                        setStatus(value);
                        pagination.setPage(1);
                    }}
                    icon={ListFilter}
                />
                <div className="toolbar-end">
                    <OptionMenu
                        label={`Sort: ${sort}`}
                        options={['Release date', 'Name']}
                        value={sort}
                        onChange={(value) => {
                            setSort(value);
                            pagination.setPage(1);
                        }}
                        icon={ArrowUpDown}
                    />
                </div>
            </div>
            <div className="table-panel release-table">
                <Table aria-label="Releases">
                    <TableHeader>
                        <TableRow>
                            {['Release', 'Status', 'Release date', 'Tasks', 'Completion'].map(
                                (item) => (
                                    <TableHead key={item}>{item}</TableHead>
                                ),
                            )}
                            <TableHead>
                                <span className="sr-only">Actions</span>
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {pagination.pageRows.map((release) => (
                            <TableRow key={release.id} data-featured={release.id === 'v1.8'}>
                                <TableCell>
                                    <div className="project-identity">
                                        <IconTile
                                            icon={Rocket}
                                            tone={release.id === 'v1.8' ? 'orange' : 'slate'}
                                        />
                                        <span>
                                            <strong>{release.name}</strong>
                                            <small className="task-key">{release.id}</small>
                                        </span>
                                    </div>
                                </TableCell>
                                <TableCell>
                                    <StatusBadge status={release.status} release />
                                </TableCell>
                                <TableCell>
                                    <span className="release-date">
                                        <CalendarDays />
                                        {release.date}
                                    </span>
                                </TableCell>
                                <TableCell>{release.total}</TableCell>
                                <TableCell>
                                    <Meter done={release.done} total={release.total} />
                                </TableCell>
                                <TableCell>
                                    {linkedReleaseIds.has(release.id) ? (
                                        <Link
                                            className="table-link"
                                            to={`${structureHref}?release=${release.id}`}
                                        >
                                            Open release <ArrowUpRight />
                                        </Link>
                                    ) : (
                                        <span className="table-link" aria-disabled="true">
                                            Open release <ArrowUpRight />
                                        </span>
                                    )}
                                </TableCell>
                            </TableRow>
                        ))}
                        {!filtered.length && (
                            <TableRow>
                                <TableCell colSpan={6} className="empty-state">
                                    No matching releases
                                </TableCell>
                            </TableRow>
                        )}
                    </TableBody>
                </Table>
                <TablePagination
                    page={pagination.page}
                    pageSize={pagination.pageSize}
                    total={filtered.length}
                    pageCount={pagination.pageCount}
                    pageSizes={[10, 25, 50, 100]}
                    labels={{ singular: 'release', plural: 'releases' }}
                    onPageChange={pagination.setPage}
                    onPageSizeChange={pagination.changePageSize}
                />
            </div>
            <Panel className="release-backlog">
                <IconTile icon={Folder} />
                <div>
                    <h2>Backlog</h2>
                    <p>2 tasks without a release</p>
                </div>
                <Link className="table-link" to={`${structureHref}?release=Backlog`}>
                    View in Structure <ChevronRight />
                </Link>
            </Panel>
        </>
    );
}
