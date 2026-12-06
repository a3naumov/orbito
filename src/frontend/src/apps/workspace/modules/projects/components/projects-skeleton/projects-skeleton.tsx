import { TableCell, TableRow } from '@/shared/ui';
import './styles.css';

const rows = [
    { title: 86, description: 238 },
    { title: 102, description: 206 },
    { title: 74, description: 194 },
];

export function ProjectsSkeleton({ pageSize }: { pageSize: number }) {
    return rows.slice(0, pageSize).map(({ title, description }) => (
        <TableRow key={title} className="workspace-projects-skeleton-row" aria-hidden="true">
            <TableCell>
                <div className="workspace-projects-skeleton-item">
                    <span className="workspace-projects-skeleton-icon" />
                    <div className="workspace-projects-skeleton-lines">
                        <span
                            className="workspace-projects-skeleton-title"
                            style={{ width: title }}
                        />
                        <span
                            className="workspace-projects-skeleton-description"
                            style={{ width: description }}
                        />
                    </div>
                </div>
            </TableCell>
            <TableCell className="workspace-projects-key">
                <span className="workspace-projects-skeleton-key" />
            </TableCell>
            <TableCell className="workspace-projects-actions">
                <span className="workspace-projects-skeleton-action" />
            </TableCell>
        </TableRow>
    ));
}
