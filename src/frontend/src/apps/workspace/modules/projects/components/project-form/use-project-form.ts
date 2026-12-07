import { useField, useForm, useStore } from '@tanstack/react-form';
import { useRef, useState } from 'react';
import type { ChangeEvent, SubmitEvent } from 'react';
import { focusFirstInvalidField } from '@/apps/workspace/shared/forms';
import { readProjectErrors } from '../../api';
import type { Project, ProjectDetails } from '../../api';
import { projectFormSchema, suggestProjectKey, uppercaseProjectKey } from './project-form-schema';
import type { ProjectDraft } from './project-form-schema';

export interface ProjectFormOptions {
    initialDetails: ProjectDetails | undefined;
    welcoming: boolean;
    onSubmit: (details: ProjectDetails) => Promise<Project>;
    onSaved: (project: Project) => void;
}

type ProjectErrors = ReturnType<typeof readProjectErrors>;
const fieldOrder = ['name', 'key', 'description'] as const;

function toDraft(details?: ProjectDetails): ProjectDraft {
    return {
        name: details?.name ?? '',
        key: details?.key ?? '',
        description: details?.description ?? '',
    };
}

export function useProjectForm({
    initialDetails,
    welcoming,
    onSubmit,
    onSaved,
}: ProjectFormOptions) {
    const [savedDetails, setSavedDetails] = useState(initialDetails);
    const [serverErrors, setServerErrors] = useState<ProjectErrors>({});
    const formRef = useRef<HTMLFormElement>(null);
    const manualKey = useRef(false);
    const editing = initialDetails !== undefined;
    const form = useForm({
        defaultValues: toDraft(savedDetails),
        validators: { onSubmit: projectFormSchema },
        onSubmitInvalid: ({ formApi }) => {
            setServerErrors({});
            focusFirstInvalidField(formRef.current, fieldOrder, (field) =>
                Boolean(formApi.getFieldMeta(field)?.errors.length),
            );
        },
        onSubmit: async ({ value, formApi }) => {
            const element = formRef.current;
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
    const controls = { name, key, description };
    const normalizedName = name.state.value.trim();
    const normalizedKey = key.state.value.trim();
    const unchanged =
        savedDetails !== undefined &&
        normalizedName === savedDetails.name &&
        normalizedKey === savedDetails.key &&
        (description.state.value.trim() || null) === savedDetails.description;

    function updateField(field: keyof ProjectDraft, value: string) {
        const suggestedKey = field === 'name' && !editing && !manualKey.current;

        if (field === 'key') {
            manualKey.current = true;
        }

        controls[field].handleChange(field === 'key' ? uppercaseProjectKey(value) : value);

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

    function fieldProps(field: keyof ProjectDraft) {
        return {
            name: field,
            value: controls[field].state.value,
            onBlur: controls[field].handleBlur,
            onChange: (event: ChangeEvent<HTMLInputElement | HTMLTextAreaElement>) => {
                updateField(field, event.currentTarget.value);
            },
        };
    }

    function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
        event.preventDefault();

        if (!form.state.isSubmitting && !unchanged) {
            void form.handleSubmit();
        }
    }

    return {
        formRef,
        editing,
        isPending,
        disableSubmit:
            (!welcoming && (!normalizedName || !normalizedKey)) || unchanged || isPending,
        errors: {
            name: serverErrors.name ?? name.state.meta.errors[0]?.message,
            key: serverErrors.key ?? key.state.meta.errors[0]?.message,
            description: serverErrors.description ?? description.state.meta.errors[0]?.message,
            form: serverErrors.form,
        },
        fields: {
            name: fieldProps('name'),
            key: fieldProps('key'),
            description: fieldProps('description'),
        },
        handleSubmit,
    };
}
