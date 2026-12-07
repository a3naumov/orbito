import { useId } from 'react';
import type { ReactNode } from 'react';
import './styles.css';

interface ProjectEditorProps {
    title: string;
    projectName?: string;
    children: ReactNode;
}

export function ProjectEditor({ title, projectName, children }: ProjectEditorProps) {
    const titleId = useId();

    return (
        <section className="project-editor" aria-labelledby={titleId}>
            <header className="project-editor-heading">
                <h1 id={titleId}>{title}</h1>
                {projectName && <p>{projectName}</p>}
            </header>
            {children}
        </section>
    );
}
