import { LoaderCircle } from 'lucide-react';
import { useId, useRef, useState } from 'react';
import type { SubmitEvent } from 'react';
import { Link } from 'react-router';
import type { To } from 'react-router';
import { z } from 'zod';
import { Button, FormErrorAlert, Input, Label, Textarea } from '@/shared/ui';
import { readProjectErrors } from '../../api';
import type { Project, ProjectDetails } from '../../api';
import { ProjectFieldError } from './project-field-error';
import { projectFormSchema, suggestProjectKey, uppercaseProjectKey } from './project-form-schema';
import type { ProjectDraft } from './project-form-schema';
import './styles.css';

type ProjectFormProps = {
    onSubmit: (details: ProjectDetails) => Promise<Project>;
    onSaved: (project: Project) => void;
} & (
    | { listLocation: To; initialDetails?: ProjectDetails; onBack?: never }
    | { listLocation?: never; initialDetails?: never; onBack: () => void }
);

type ProjectErrors = ReturnType<typeof readProjectErrors>;

function toDraft(details?: ProjectDetails): ProjectDraft {
    return {
        name: details?.name ?? '',
        key: details?.key ?? '',
        description: details?.description ?? '',
    };
}

export function ProjectForm({
    listLocation,
    initialDetails,
    onBack,
    onSubmit,
    onSaved,
}: ProjectFormProps) {
    const [draft, setDraft] = useState(() => toDraft(initialDetails));
    const [savedDetails, setSavedDetails] = useState(initialDetails);
    const [errors, setErrors] = useState<ProjectErrors>({});
    const [isPending, setPending] = useState(false);
    const formId = useId();
    const submitting = useRef(false);
    const manualKey = useRef(false);
    const editing = initialDetails !== undefined;
    const welcoming = onBack !== undefined;
    const action = editing ? 'Save changes' : 'Create project';
    const pendingAction = editing ? 'Saving changes…' : 'Creating project…';
    const unchanged =
        savedDetails !== undefined &&
        draft.name.trim() === savedDetails.name &&
        draft.key.trim() === savedDetails.key &&
        (draft.description.trim() || null) === savedDetails.description;

    function updateField(field: keyof ProjectDraft, value: string) {
        const suggestedKey = field === 'name' && !editing && !manualKey.current;

        if (field === 'key') {
            manualKey.current = true;
        }

        setDraft((previous) => ({
            ...previous,
            [field]: field === 'key' ? uppercaseProjectKey(value) : value,
            ...(suggestedKey && { key: suggestProjectKey(value) }),
        }));
        setErrors((previous) => ({
            ...previous,
            [field]: undefined,
            ...(suggestedKey && { key: undefined }),
            form: undefined,
        }));
    }

    function showErrors(form: HTMLFormElement, nextErrors: ProjectErrors) {
        setErrors(nextErrors);
        const field = (['name', 'key', 'description'] as const).find((name) => nextErrors[name]);

        if (field) {
            const input = form.elements.namedItem(field);

            if (input instanceof HTMLElement) {
                input.focus();
            }
        }
    }

    async function submit(event: SubmitEvent<HTMLFormElement>) {
        event.preventDefault();

        if (submitting.current || unchanged) {
            return;
        }

        const form = event.currentTarget;
        const result = projectFormSchema.safeParse(draft);

        if (!result.success) {
            const fields = z.flattenError(result.error).fieldErrors;
            showErrors(form, {
                name: fields.name?.[0],
                key: fields.key?.[0],
                description: fields.description?.[0],
            });

            return;
        }

        submitting.current = true;
        setPending(true);
        setErrors({});

        try {
            const saved = await onSubmit(result.data);

            if (form.isConnected) {
                setDraft(toDraft(saved));
                setSavedDetails(saved);
                onSaved(saved);
            }
        } catch (error) {
            if (form.isConnected) {
                const fallback = editing
                    ? 'Your edits are still in the form. Try saving again in a moment.'
                    : 'Your project details are still in the form. Try again in a moment.';
                showErrors(form, readProjectErrors(error, fallback));
            }
        } finally {
            submitting.current = false;
            setPending(false);
        }
    }

    const alert = errors.form && (
        <FormErrorAlert
            title={editing ? 'Couldn’t save changes' : 'Couldn’t create project'}
            description={errors.form}
        />
    );

    return (
        <form
            className="project-form"
            data-editing={editing || undefined}
            data-welcome={welcoming || undefined}
            noValidate
            onSubmit={(event) => {
                void submit(event);
            }}
        >
            {!welcoming && alert}
            <div className="project-form-details">
                {welcoming ? (
                    <div className="first-project-heading">
                        <h1>Create your first project</h1>
                        <p>You can change these details later in project settings.</p>
                    </div>
                ) : (
                    <h2>Project details</h2>
                )}
                {welcoming && alert && <div className="first-project-alert">{alert}</div>}
                <div className="project-form-fields">
                    <div className="project-form-identity">
                        <div className="project-form-field">
                            <Label htmlFor={`${formId}-name`}>
                                Project name {!welcoming && <span aria-hidden="true">*</span>}
                            </Label>
                            <Input
                                id={`${formId}-name`}
                                name="name"
                                placeholder="e.g. Atlas"
                                autoComplete="off"
                                required
                                readOnly={isPending}
                                aria-invalid={errors.name ? true : undefined}
                                aria-describedby={errors.name ? `${formId}-name-error` : undefined}
                                value={draft.name}
                                onChange={(event) => updateField('name', event.currentTarget.value)}
                            />
                            {errors.name && (
                                <ProjectFieldError
                                    id={`${formId}-name-error`}
                                    message={errors.name}
                                />
                            )}
                        </div>
                        <div className="project-form-field">
                            <Label htmlFor={`${formId}-key`}>
                                Project key {!welcoming && <span aria-hidden="true">*</span>}
                            </Label>
                            <Input
                                id={`${formId}-key`}
                                name="key"
                                placeholder="e.g. AT"
                                autoComplete="off"
                                autoCapitalize="characters"
                                spellCheck={false}
                                required
                                readOnly={isPending}
                                aria-invalid={errors.key ? true : undefined}
                                aria-describedby={
                                    errors.key
                                        ? `${formId}-key-error ${formId}-key-help`
                                        : `${formId}-key-help`
                                }
                                value={draft.key}
                                onChange={(event) => updateField('key', event.currentTarget.value)}
                            />
                            <p id={`${formId}-key-help`} className="project-form-hint">
                                {editing
                                    ? 'Used in task keys like AT-146.'
                                    : 'Used in task keys, e.g. AT-146.'}
                            </p>
                            {errors.key && (
                                <ProjectFieldError
                                    id={`${formId}-key-error`}
                                    message={errors.key}
                                />
                            )}
                        </div>
                    </div>
                    <div className="project-form-field">
                        <Label htmlFor={`${formId}-description`}>
                            {welcoming ? 'Description (optional)' : 'Description'}
                        </Label>
                        <Textarea
                            id={`${formId}-description`}
                            name="description"
                            placeholder="What will this project track?"
                            rows={3}
                            readOnly={isPending}
                            aria-invalid={errors.description ? true : undefined}
                            aria-describedby={
                                errors.description ? `${formId}-description-error` : undefined
                            }
                            value={draft.description}
                            onChange={(event) =>
                                updateField('description', event.currentTarget.value)
                            }
                        />
                        {errors.description && (
                            <ProjectFieldError
                                id={`${formId}-description-error`}
                                message={errors.description}
                            />
                        )}
                    </div>
                </div>
            </div>
            <div className="project-form-actions">
                {onBack ? (
                    <Button
                        type="button"
                        className="project-form-cancel"
                        variant="outline"
                        disabled={isPending}
                        onClick={onBack}
                    >
                        Back
                    </Button>
                ) : (
                    <Button className="project-form-cancel" variant="outline" asChild>
                        <Link to={listLocation} replace>
                            Cancel
                        </Link>
                    </Button>
                )}
                <Button
                    className="project-form-submit"
                    type="submit"
                    disabled={
                        (!welcoming && (!draft.name.trim() || !draft.key.trim())) ||
                        unchanged ||
                        isPending
                    }
                    data-submitting={isPending || undefined}
                >
                    {isPending && (
                        <LoaderCircle className="motion-safe:animate-spin" aria-hidden="true" />
                    )}
                    {isPending ? pendingAction : action}
                </Button>
            </div>
            <span className="sr-only" role="status">
                {isPending ? pendingAction : null}
            </span>
        </form>
    );
}
