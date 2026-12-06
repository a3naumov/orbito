import { Box, Check } from 'lucide-react';
import { startTransition } from 'react';
import type { ReactNode } from 'react';
import { useNavigate } from 'react-router';
import type { CurrentUser } from '@/apps/workspace/shared/current-user';
import { Brand, Button, IconTile } from '@/shared/ui';
import { NameForm } from '../../components';
import type { WelcomeProgress, WelcomeProjectFormProps } from '../../contracts';
import './styles.css';

interface WelcomePageProps {
    user: CurrentUser;
    progress: WelcomeProgress;
    onProgress: (progress: WelcomeProgress | null) => void;
    renderProjectForm: (props: WelcomeProjectFormProps) => ReactNode;
    projectHref: (id: string) => string;
}

const welcomeSteps = [
    { id: 'name', label: 'Your name' },
    { id: 'first-project', label: 'First project' },
] as const;

export function WelcomePage({
    user,
    progress,
    onProgress,
    renderProjectForm,
    projectHref,
}: WelcomePageProps) {
    const navigate = useNavigate();

    return (
        <div className="workspace-welcome">
            <header className="welcome-header">
                <Brand to="/" />
            </header>
            <main className="welcome-body">
                <div className="welcome-panel">
                    <ol className="welcome-steps" aria-label="Welcome progress">
                        {welcomeSteps.map(({ id, label }, index) => {
                            const current = progress.step === id;
                            const complete =
                                progress.step === 'project-ready' || (id === 'name' && !current);

                            return (
                                <li key={id} aria-current={current ? 'step' : undefined}>
                                    <span
                                        className="welcome-step-number"
                                        data-complete={complete || undefined}
                                        aria-hidden="true"
                                    >
                                        {complete ? <Check /> : index + 1}
                                    </span>
                                    <span>{label}</span>
                                    {complete && <span className="sr-only">Completed</span>}
                                </li>
                            );
                        })}
                    </ol>
                    {progress.step === 'name' && (
                        <NameForm
                            key={user.id}
                            user={user}
                            mode="welcome"
                            onBeforeSave={() => onProgress({ step: 'name' })}
                            onSaved={() => onProgress({ step: 'first-project' })}
                        />
                    )}
                    {progress.step !== 'project-ready' && (
                        <div hidden={progress.step !== 'first-project'}>
                            {renderProjectForm({
                                onBack: () => onProgress({ step: 'name' }),
                                onCreated: (project) =>
                                    onProgress({ step: 'project-ready', project }),
                            })}
                        </div>
                    )}
                    {progress.step === 'project-ready' && (
                        <section className="welcome-ready">
                            <div className="welcome-ready-body">
                                <span className="welcome-ready-icon" aria-hidden="true">
                                    <Check />
                                </span>
                                <h1>Your project is ready</h1>
                                <p>
                                    {progress.project.name} is ready for its first tasks and
                                    releases.
                                </p>
                                <div className="welcome-ready-project">
                                    <IconTile icon={Box} />
                                    <strong>{progress.project.name}</strong>
                                    <span>{progress.project.key}</span>
                                </div>
                            </div>
                            <div className="welcome-ready-actions">
                                <Button
                                    type="button"
                                    onClick={() => {
                                        startTransition(() => {
                                            onProgress(null);
                                            void navigate(projectHref(progress.project.id), {
                                                replace: true,
                                            });
                                        });
                                    }}
                                >
                                    Open project
                                </Button>
                            </div>
                        </section>
                    )}
                </div>
            </main>
        </div>
    );
}
