import { useField, useForm, useStore } from '@tanstack/react-form';
import { LoaderCircle } from 'lucide-react';
import { useId, useRef, useState } from 'react';
import { Link } from 'react-router';
import type { To } from 'react-router';
import { focusFirstInvalidField } from '@/apps/workspace/shared/forms';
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
const fieldOrder = ['name', 'key', 'description'] as const;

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
    const [savedDetails, setSavedDetails] = useState(initialDetails);
    const [serverErrors, setServerErrors] = useState<ProjectErrors>({});
    const formId = useId();
    const formElement = useRef<HTMLFormElement>(null);
    const manualKey = useRef(false);
    const editing = initialDetails !== undefined;
    const welcoming = onBack !== undefined;
    const action = editing ? 'Save changes' : 'Create project';
    const pendingAction = editing ? 'Saving changes…' : 'Creating project…';
    const form = useForm({
        defaultValues: toDraft(savedDetails),
        validators: { onSubmit: projectFormSchema },
        onSubmitInvalid: ({ formApi }) => {
            setServerErrors({});
            focusFirstInvalidField(formElement.current, fieldOrder, (field) =>
                Boolean(formApi.getFieldMeta(field)?.errors.length),
            );
        },
        onSubmit: async ({ value, formApi }) => {
            const element = formElement.current;
            setServerErrors({});

            try {
                const saved = await onSubmit(projectFormSchema.parse(value));

                if (element?.isConnected) {
                    formApi.reset(toDraft(saved));
                    setSavedDetails(saved);
                    onSaved(saved);
                }
            } catch (error) {
                if (element?.isConnected) {
                    const fallback = editing
                        ? 'Your edits are still in the form. Try saving again in a moment.'
                        : 'Your project details are still in the form. Try again in a moment.';
                    const nextErrors = readProjectErrors(error, fallback);
                    setServerErrors(nextErrors);
                    focusFirstInvalidField(element, fieldOrder, (field) =>
                        Boolean(nextErrors[field]),
                    );
                }
            }
        },
    });
    const name = useField({ form, name: 'name' });
    const key = useField({ form, name: 'key' });
    const description = useField({ form, name: 'description' });
    const isPending = useStore(form.store, (state) => state.isSubmitting);
    const draft = {
        name: name.state.value,
        key: key.state.value,
        description: description.state.value,
    };
    const fields = { name, key, description };
    const errors = {
        name: serverErrors.name ?? name.state.meta.errors[0]?.message,
        key: serverErrors.key ?? key.state.meta.errors[0]?.message,
        description: serverErrors.description ?? description.state.meta.errors[0]?.message,
        form: serverErrors.form,
    };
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

        fields[field].handleChange(field === 'key' ? uppercaseProjectKey(value) : value);

        if (suggestedKey) {
            key.handleChange(suggestProjectKey(value));
        }

        setServerErrors((previous) => ({
            ...previous,
            [field]: undefined,
            ...(suggestedKey && { key: undefined }),
            form: undefined,
        }));
    }

    const alert = errors.form && (
        <FormErrorAlert
            title={editing ? 'Couldn’t save changes' : 'Couldn’t create project'}
            description={errors.form}
        />
    );

    return (
        <form
            ref={formElement}
            className="project-form"
            data-editing={editing || undefined}
            data-welcome={welcoming || undefined}
            noValidate
            onSubmit={(event) => {
                event.preventDefault();

                if (!form.state.isSubmitting && !unchanged) {
                    void form.handleSubmit();
                }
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
                                onBlur={name.handleBlur}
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
                                onBlur={key.handleBlur}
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
                            onBlur={description.handleBlur}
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
