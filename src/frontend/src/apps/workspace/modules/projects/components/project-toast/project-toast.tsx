import { ArrowUpRight, CircleCheck, X } from 'lucide-react';
import { useEffect, useEffectEvent, useRef, useState } from 'react';
import { Link } from 'react-router';
import { Button } from '@/shared/ui';
import './styles.css';

const visibleDuration = 2_000;

interface ProjectToastProps {
    kind: 'created' | 'updated' | 'archived';
    name: string;
    editLink?: { to: string; listSearch: string };
    onDismiss: () => void;
}

const toastCopy = {
    created: {
        title: 'Project created',
        message: (name: string) => `${name} is ready for its first tasks.`,
    },
    updated: {
        title: 'Project updated',
        message: (name: string) => `Your changes to ${name} were saved.`,
    },
    archived: {
        title: 'Project archived',
        message: (name: string) => `${name} is now in the archive.`,
    },
};

export function ProjectToast({ kind, name, editLink, onDismiss }: ProjectToastProps) {
    const toast = useRef<HTMLDivElement>(null);
    const [closing, setClosing] = useState(false);
    const [hovered, setHovered] = useState(false);
    const [focused, setFocused] = useState(false);
    const dismiss = useEffectEvent(onDismiss);

    useEffect(() => {
        if (closing || hovered || focused) {
            return undefined;
        }

        const timer = window.setTimeout(() => setClosing(true), visibleDuration);

        return () => window.clearTimeout(timer);
    }, [closing, hovered, focused]);

    useEffect(() => {
        if (!closing) {
            return undefined;
        }

        const [animation] = toast.current?.getAnimations() ?? [];

        if (!animation) {
            dismiss();

            return undefined;
        }

        let active = true;

        function finishClosing() {
            if (active) {
                dismiss();
            }
        }

        void animation.finished.then(finishClosing, finishClosing);

        return () => {
            active = false;
        };
    }, [closing]);

    return (
        <div
            ref={toast}
            className="project-toast"
            data-closing={closing || undefined}
            onPointerEnter={(event) => {
                if (event.pointerType !== 'touch') {
                    setHovered(true);
                }
            }}
            onPointerLeave={() => setHovered(false)}
            onFocus={() => setFocused(true)}
            onBlur={(event) => {
                if (!event.currentTarget.contains(event.relatedTarget)) {
                    setFocused(false);
                }
            }}
        >
            <span className="project-toast-icon" aria-hidden="true">
                <CircleCheck />
            </span>
            <div className="project-toast-content">
                <div className="project-toast-message" role="status">
                    <strong>{toastCopy[kind].title}</strong>
                    <p>{toastCopy[kind].message(name)}</p>
                </div>
                {editLink && (
                    <Button className="project-toast-action" variant="link" asChild>
                        <Link
                            to={editLink.to}
                            state={{ projectsSearch: editLink.listSearch }}
                            replace
                        >
                            Open project
                            <ArrowUpRight aria-hidden="true" />
                        </Link>
                    </Button>
                )}
            </div>
            <Button
                className="project-toast-dismiss"
                type="button"
                variant="ghost"
                size="icon-xs"
                aria-label="Dismiss notification"
                onClick={() => setClosing(true)}
            >
                <X aria-hidden="true" />
            </Button>
        </div>
    );
}
