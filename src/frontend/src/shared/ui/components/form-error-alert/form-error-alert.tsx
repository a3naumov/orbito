import { CircleAlert } from 'lucide-react';
import './styles.css';

interface FormErrorAlertProps {
    title: string;
    description: string;
}

export function FormErrorAlert({ title, description }: FormErrorAlertProps) {
    return (
        <div className="form-error-alert" role="alert">
            <span className="form-error-alert-icon" aria-hidden="true">
                <CircleAlert />
            </span>
            <div className="form-error-alert-message">
                <strong>{title}</strong>
                <p>{description}</p>
            </div>
        </div>
    );
}
