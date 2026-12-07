import { LoaderCircle } from 'lucide-react';
import { useId } from 'react';
import { Link } from 'react-router';
import type { To } from 'react-router';
import { Button, FormErrorAlert, Input, Label, Textarea } from '@/shared/ui';
import type { ProjectDetails } from '../../api';
import { ProjectFieldError } from './project-field-error';
import { useProjectForm } from './use-project-form';
import type { ProjectFormOptions } from './use-project-form';
import './styles.css';

type ProjectFormProps = Pick<ProjectFormOptions, 'onSubmit' | 'onSaved'> &
    (
        | { listLocation: To; initialDetails?: ProjectDetails; onBack?: never }
        | { listLocation?: never; initialDetails?: never; onBack: () => void }
    );

export function ProjectForm({
    listLocation,
    initialDetails,
    onBack,
    onSubmit,
    onSaved,
}: ProjectFormProps) {
    const formId = useId();
    const welcoming = onBack !== undefined;
    const { formRef, editing, isPending, disableSubmit, errors, fields, handleSubmit } =
        useProjectForm({ initialDetails, welcoming, onSubmit, onSaved });
    const action = editing ? 'Save changes' : 'Create project';
    const pendingAction = editing ? 'Saving changes…' : 'Creating project…';

    const alert = errors.form && (
        <FormErrorAlert
            title={editing ? 'Couldn’t save changes' : 'Couldn’t create project'}
            description={errors.form}
        />
    );

    return (
        <form
            ref={formRef}
            className="project-form"
            data-editing={editing || undefined}
            data-welcome={welcoming || undefined}
            noValidate
            onSubmit={handleSubmit}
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
                                placeholder="e.g. Atlas"
                                autoComplete="off"
                                required
                                readOnly={isPending}
                                aria-invalid={errors.name ? true : undefined}
                                aria-describedby={errors.name ? `${formId}-name-error` : undefined}
                                {...fields.name}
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
                                {...fields.key}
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
                            placeholder="What will this project track?"
                            rows={3}
                            readOnly={isPending}
                            aria-invalid={errors.description ? true : undefined}
                            aria-describedby={
                                errors.description ? `${formId}-description-error` : undefined
                            }
                            {...fields.description}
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
                    disabled={disableSubmit}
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
