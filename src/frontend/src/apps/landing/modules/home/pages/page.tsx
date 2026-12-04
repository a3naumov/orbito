import { useEffect } from 'react';
import { useLocation } from 'react-router';
import {
    MarketingLinks,
    GetStarted,
    StructurePreview,
    ReleaseDiagram,
    ScreenshotCard,
} from '../components';
import { Brand, IconTile, StatusBadge } from '@/shared/ui';
import { previewReleases as releases, previewTasks as tasks } from '../fixtures';
import atlasBoard from '../assets/atlas-board.png';
import { ArrowRight, ClipboardList, Paperclip } from 'lucide-react';
import taskView from '../assets/task-view.png';
import { benefits } from './benefits';
import './styles.css';

export function LandingPage({
    signInHref,
    signUpHref,
}: {
    signInHref: string;
    signUpHref: string;
}) {
    const location = useLocation();

    useEffect(() => {
        if (location.hash) document.getElementById(location.hash.slice(1))?.scrollIntoView();
    }, [location]);

    return (
        <div className="marketing-page">
            <header className="marketing-nav">
                <div className="marketing-container">
                    <Brand to="/" inverted />
                    <nav aria-label="Product sections">
                        <MarketingLinks />
                    </nav>
                    <div className="marketing-nav-actions">
                        <a href={signInHref}>Sign in</a>
                        <GetStarted href={signUpHref} />
                    </div>
                </div>
            </header>
            <main>
                <section className="marketing-hero" id="product">
                    <div className="hero-copy">
                        <h1>
                            Plan the release.
                            <br />
                            See the work.
                        </h1>
                        <p>
                            Orbito gives your team one place to organize tasks, see what’s moving,
                            and ship releases together.
                        </p>
                        <GetStarted href={signUpHref} />
                    </div>
                    <StructurePreview releases={releases} tasks={tasks} />
                </section>
                <section id="workflow" className="marketing-section">
                    <div className="marketing-container section-layout workflow-layout">
                        <div className="marketing-copy">
                            <h2>Everyone knows what ships next.</h2>
                            <p>
                                From planning to review, the next step is visible to the whole team.
                            </p>
                            <ul className="marketing-benefits">
                                {benefits.map(({ title, body, icon }) => (
                                    <li key={title}>
                                        <IconTile icon={icon} tone="orange" />
                                        <div>
                                            <strong>{title}</strong>
                                            <span>{body}</span>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        </div>
                        <ReleaseDiagram releases={releases} />
                    </div>
                </section>
                <section id="board" className="marketing-section board-section">
                    <div className="marketing-container section-layout board-layout">
                        <ScreenshotCard src={atlasBoard} title="Atlas Board" />
                        <div className="marketing-copy">
                            <h2>See where work is waiting.</h2>
                            <p>
                                Follow tasks through four stages and spot the work that’s waiting
                                for review.
                            </p>
                            <div className="marketing-statuses">
                                {['To do', 'In progress', 'In review', 'Done'].map(
                                    (status, index) => (
                                        <span key={status}>
                                            {index > 0 && <ArrowRight />}
                                            <StatusBadge status={status} />
                                        </span>
                                    ),
                                )}
                            </div>
                        </div>
                    </div>
                </section>
                <section id="task-view" className="marketing-section">
                    <div className="marketing-container section-layout task-layout">
                        <div className="marketing-copy">
                            <h2>Keep the decision with the task.</h2>
                            <p>
                                Put the description, files and discussion next to the task’s status
                                and owner, so teammates can pick up the work with the context they
                                need.
                            </p>
                            <ul className="marketing-benefits compact">
                                <li>
                                    <IconTile icon={ClipboardList} tone="orange" />
                                    <strong>Description and criteria</strong>
                                </li>
                                <li>
                                    <IconTile icon={Paperclip} tone="orange" />
                                    <strong>Attachments and comments</strong>
                                </li>
                            </ul>
                        </div>
                        <ScreenshotCard
                            task
                            src={taskView}
                            title="AT-146 · Add project-level roles"
                        />
                    </div>
                </section>
                <section className="marketing-final">
                    <h2>Make the next release clearer.</h2>
                    <GetStarted href={signUpHref} />
                </section>
            </main>
            <footer className="marketing-footer">
                <div className="marketing-container">
                    <Brand to="/" inverted />
                    <nav aria-label="Footer">
                        <MarketingLinks />
                        <a href={signInHref}>Sign in</a>
                    </nav>
                </div>
            </footer>
        </div>
    );
}
