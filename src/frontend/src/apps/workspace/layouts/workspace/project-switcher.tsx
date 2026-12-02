import { useState } from 'react';
import { Popover, PopoverTrigger, PopoverContent } from '@/shared/ui';
import { ProjectMark, SearchField } from '@/apps/workspace/shared/workspace-ui';
import { ChevronDown, Check, Folder } from 'lucide-react';
import { projects } from '@/apps/workspace/modules/projects';
import { Link } from 'react-router';
import { routes } from '../../navigation';

export function ProjectSwitcher({ onNavigate }: { onNavigate?: () => void }) {
    const [query, setQuery] = useState('');
    const [open, setOpen] = useState(false);

    return (
        <Popover open={open} onOpenChange={setOpen}>
            <PopoverTrigger asChild>
                <button type="button" className="project-trigger" aria-label="Switch project">
                    <ProjectMark size="small" />
                    <strong>Atlas</strong>
                    <ChevronDown />
                </button>
            </PopoverTrigger>
            <PopoverContent
                side="bottom"
                align="start"
                className="workspace-popover dark-popover project-popover"
            >
                <h2>Switch project</h2>
                <SearchField placeholder="Find a project…" value={query} onChange={setQuery} />
                <div className="switch-project-list">
                    {projects
                        .filter((project) =>
                            project.name.toLowerCase().includes(query.trim().toLowerCase()),
                        )
                        .map((project) =>
                            project.name === 'Atlas' ? (
                                <Link
                                    key={project.key}
                                    to={routes.overview}
                                    className="switch-project current"
                                    onClick={() => {
                                        setOpen(false);
                                        onNavigate?.();
                                    }}
                                >
                                    <ProjectMark size="small" tone={project.tone} />
                                    <span>{project.name}</span>
                                    <Check />
                                </Link>
                            ) : (
                                <div
                                    key={project.key}
                                    className="switch-project"
                                    aria-disabled="true"
                                >
                                    <ProjectMark size="small" tone={project.tone} />
                                    <span>{project.name}</span>
                                </div>
                            ),
                        )}
                </div>
                <Link
                    className="switch-project all-projects-link"
                    to={routes.projects}
                    onClick={() => {
                        setOpen(false);
                        onNavigate?.();
                    }}
                >
                    <Folder /> View all projects
                </Link>
            </PopoverContent>
        </Popover>
    );
}
