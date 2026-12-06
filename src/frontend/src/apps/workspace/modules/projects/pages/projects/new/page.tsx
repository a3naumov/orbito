import { ChevronRight } from 'lucide-react';
import { Link, useLocation, useNavigate } from 'react-router';
import { CreateProjectForm } from '../../../components';
import { projectsPath } from '../../../routes';
import './styles.css';

export function NewProjectPage() {
    const state: unknown = useLocation().state;
    const navigate = useNavigate();
    const search =
        state &&
        typeof state === 'object' &&
        'projectsSearch' in state &&
        typeof state.projectsSearch === 'string' &&
        state.projectsSearch.startsWith('?')
            ? state.projectsSearch
            : '';
    const listLocation = { pathname: projectsPath, search };

    return (
        <section className="workspace-new-project" aria-labelledby="new-project-title">
            <nav className="workspace-new-project-breadcrumb" aria-label="Breadcrumb">
                <Link to={listLocation} replace>
                    All projects
                </Link>
                <ChevronRight aria-hidden="true" />
                <span aria-current="page">New project</span>
            </nav>
            <h1 id="new-project-title">New project</h1>
            <CreateProjectForm
                listLocation={listLocation}
                onCreated={(createdProjectName) => {
                    void navigate(listLocation, { replace: true, state: { createdProjectName } });
                }}
            />
        </section>
    );
}
