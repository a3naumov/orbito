import { CircleAlert } from 'lucide-react';

export function ProjectFieldError({ id, message }: { id: string; message: string }) {
    return (
        <p id={id} className="project-form-error" role="alert">
            <CircleAlert aria-hidden="true" />
            {message}
        </p>
    );
}
