import { ChevronRight } from 'lucide-react';
import { useId } from 'react';
import type { ReactNode } from 'react';
import { Link } from 'react-router';
import type { To } from 'react-router';
import './styles.css';

interface ProjectEditorProps {
    title: string;
    projectName?: string;
    listLocation: To;
    children: ReactNode;
}

export function ProjectEditor({ title, projectName, listLocation, children }: ProjectEditorProps) {
    const titleId = useId();

    return (
        <section className="project-editor" aria-labelledby={titleId}>
            <nav className="project-editor-breadcrumb" aria-label="Breadcrumb">
                <Link to={listLocation} replace>
                    All projects
                </Link>
                <ChevronRight aria-hidden="true" />
                <span aria-current="page">{title}</span>
            </nav>
            <header className="project-editor-heading">
                <h1 id={titleId}>{title}</h1>
                {projectName && <p>{projectName}</p>}
            </header>
            {children}
        </section>
    );
}
