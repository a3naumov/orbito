import { ArrowUpRight, CircleCheck, X } from 'lucide-react';
import { useEffect, useEffectEvent, useRef, useState } from 'react';
import { Button } from '@/shared/ui';
import './styles.css';

const visibleDuration = 2_000;

interface ProjectCreatedToastProps {
    name: string;
    onDismiss: () => void;
}

export function ProjectCreatedToast({ name, onDismiss }: ProjectCreatedToastProps) {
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
            className="project-created-toast"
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
            <span className="project-created-toast-icon" aria-hidden="true">
                <CircleCheck />
            </span>
            <div className="project-created-toast-content">
                <div className="project-created-toast-message" role="status">
                    <strong>Project created</strong>
                    <p>{name} is ready for its first tasks.</p>
                </div>
                <Button
                    className="project-created-toast-action"
                    type="button"
                    variant="link"
                    disabled
                >
                    Open project
                    <ArrowUpRight aria-hidden="true" />
                </Button>
            </div>
            <Button
                className="project-created-toast-dismiss"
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
