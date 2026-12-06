import { useMutation } from '@tanstack/react-query';
import { CircleAlert, LoaderCircle } from 'lucide-react';
import { useId, useRef, useState } from 'react';
import type { SubmitEvent } from 'react';
import { Link } from 'react-router';
import type { To } from 'react-router';
import { Button, Input, Label } from '@/shared/ui';
import { readCreateProjectError } from '../../api';
import { createProjectMutation } from '../../queries';
import { projectNameSchema } from './project-name-schema';
import './styles.css';

interface CreateProjectFormProps {
    listLocation: To;
    onCreated: (name: string) => void;
}

export function CreateProjectForm({ listLocation, onCreated }: CreateProjectFormProps) {
    const [name, setName] = useState('');
    const [errors, setErrors] = useState<ReturnType<typeof readCreateProjectError>>({});
    const inputId = useId();
    const nameInput = useRef<HTMLInputElement>(null);
    const submitting = useRef(false);
    const { isPending, mutate } = useMutation(createProjectMutation);

    function submit(event: SubmitEvent<HTMLFormElement>) {
        event.preventDefault();

        if (submitting.current) {
            return;
        }

        const result = projectNameSchema.safeParse(name);

        if (!result.success) {
            setErrors({ name: result.error.issues[0]?.message ?? 'Enter a project name.' });
            nameInput.current?.focus();

            return;
        }

        submitting.current = true;
        setErrors({});
        mutate(
            { name: result.data },
            {
                onSuccess: (project) => onCreated(project.name),
                onError: (error) => {
                    const nextErrors = readCreateProjectError(error);
                    setErrors(nextErrors);

                    if (nextErrors.name) {
                        nameInput.current?.focus();
                    }
                },
                onSettled: () => {
                    submitting.current = false;
                },
            },
        );
    }

    return (
        <form className="create-project-form" noValidate onSubmit={submit}>
            {errors.form && (
                <p className="create-project-form-alert" role="alert">
                    <CircleAlert aria-hidden="true" />
                    {errors.form}
                </p>
            )}
            <div className="create-project-form-details">
                <h2>Project details</h2>
                <div className="create-project-form-field">
                    <Label htmlFor={inputId}>
                        Project name <span aria-hidden="true">*</span>
                    </Label>
                    <Input
                        id={inputId}
                        ref={nameInput}
                        type="text"
                        name="name"
                        placeholder="e.g. Atlas"
                        autoComplete="off"
                        required
                        readOnly={isPending}
                        aria-invalid={errors.name ? true : undefined}
                        aria-describedby={errors.name ? `${inputId}-error` : undefined}
                        value={name}
                        onChange={(event) => {
                            setName(event.currentTarget.value);

                            if (errors.name || errors.form) {
                                setErrors({});
                            }
                        }}
                    />
                    {errors.name && (
                        <p
                            id={`${inputId}-error`}
                            className="create-project-form-error"
                            role="alert"
                        >
                            <CircleAlert aria-hidden="true" />
                            {errors.name}
                        </p>
                    )}
                </div>
            </div>
            <div className="create-project-form-actions">
                <Button className="create-project-form-cancel" variant="outline" asChild>
                    <Link to={listLocation} replace>
                        Cancel
                    </Link>
                </Button>
                <Button
                    className="create-project-form-submit"
                    type="submit"
                    disabled={!name.trim() || isPending}
                    data-submitting={isPending || undefined}
                >
                    {isPending && (
                        <LoaderCircle className="motion-safe:animate-spin" aria-hidden="true" />
                    )}
                    {isPending ? 'Creating project…' : 'Create project'}
                </Button>
            </div>
            <span className="sr-only" role="status">
                {isPending ? 'Creating project…' : null}
            </span>
        </form>
    );
}
