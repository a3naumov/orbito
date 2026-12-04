import { ClipboardList, LayoutGrid, ArrowUpRight } from 'lucide-react';
import './styles.css';

export function ScreenshotCard({
    title,
    src,
    task = false,
}: {
    title: string;
    src: string;
    task?: boolean;
}) {
    return (
        <figure className={`marketing-screenshot${task ? ' marketing-screenshot-task' : ''}`}>
            <figcaption>
                {task ? <ClipboardList /> : <LayoutGrid />}
                {title}
                <ArrowUpRight />
            </figcaption>
            <img
                src={src}
                alt={
                    task
                        ? 'Orbito task view with description, attachments, comments and details'
                        : 'Atlas Board with tasks grouped into four status columns'
                }
            />
        </figure>
    );
}
