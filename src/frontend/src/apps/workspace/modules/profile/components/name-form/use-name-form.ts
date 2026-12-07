import { useField, useForm, useStore } from '@tanstack/react-form';
import { useMutation } from '@tanstack/react-query';
import { useRef, useState } from 'react';
import type { ChangeEvent, SubmitEvent } from 'react';
import { readNameErrors, updateCurrentUserMutation } from '@/apps/workspace/shared/current-user';
import type { CurrentUser, NameErrors, UserNames } from '@/apps/workspace/shared/current-user';
import { focusFirstInvalidField } from '@/apps/workspace/shared/forms';
import { nameFields, userNamesSchema } from './name-form-schema';

export interface NameFormProps {
    user: CurrentUser;
    mode: 'welcome' | 'profile';
    onBeforeSave?: () => void;
    onSaved?: () => void;
}

function namesOf(user: CurrentUser): UserNames {
    return { first_name: user.first_name ?? '', last_name: user.last_name ?? '' };
}

const fieldOrder = nameFields.map(({ name }) => name);

export function useNameForm({ user, mode, onBeforeSave, onSaved }: NameFormProps) {
    const [serverErrors, setServerErrors] = useState<NameErrors>({});
    const [saved, setSaved] = useState(false);
    const { mutateAsync } = useMutation(updateCurrentUserMutation);
    const formRef = useRef<HTMLFormElement>(null);
    const welcoming = mode === 'welcome';
    const form = useForm({
        defaultValues: namesOf(user),
        validators: { onSubmit: userNamesSchema },
        onSubmitInvalid: ({ formApi }) => {
            setServerErrors({});
            focusFirstInvalidField(formRef.current, fieldOrder, (field) =>
                Boolean(formApi.getFieldMeta(field)?.errors.length),
            );
        },
        onSubmit: async ({ value, formApi }) => {
            const element = formRef.current;
            setServerErrors({});
            setSaved(false);
            onBeforeSave?.();

            try {
                const updated = await mutateAsync(userNamesSchema.parse(value));

                if (element?.isConnected) {
                    formApi.reset(namesOf(updated));
                    setSaved(true);
                    onSaved?.();
                }
            } catch (error) {
                if (element?.isConnected) {
                    const message = welcoming
                        ? 'Your details are still in the form. Try again in a moment.'
                        : 'Your edits are still in the form. Try saving again in a moment.';
                    const nextErrors = readNameErrors(error, message);
                    setServerErrors(nextErrors);
                    focusFirstInvalidField(element, fieldOrder, (field) =>
                        Boolean(nextErrors[field]),
                    );
                }
            }
        },
    });
    const firstName = useField({ form, name: 'first_name' });
    const lastName = useField({ form, name: 'last_name' });
    const controls = { first_name: firstName, last_name: lastName };
    const isPending = useStore(form.store, (state) => state.isSubmitting);
    const dirty =
        firstName.state.value.trim() !== user.first_name ||
        lastName.state.value.trim() !== user.last_name;

    function fieldProps(name: keyof UserNames) {
        const field = controls[name];

        return {
            name,
            value: field.state.value,
            onBlur: field.handleBlur,
            onChange: (event: ChangeEvent<HTMLInputElement>) => {
                field.handleChange(event.currentTarget.value);
                setServerErrors((previous) => ({
                    ...previous,
                    [name]: undefined,
                    form: undefined,
                }));
                setSaved(false);
            },
        };
    }

    function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
        event.preventDefault();

        if (!form.state.isSubmitting && (welcoming || dirty)) {
            void form.handleSubmit();
        }
    }

    function reset() {
        form.reset(namesOf(user));
        setServerErrors({});
        setSaved(false);
    }

    return {
        formRef,
        welcoming,
        isPending,
        saved,
        disableSubmit: isPending || (!welcoming && !dirty),
        disableCancel: isPending || !dirty,
        errors: {
            first_name: serverErrors.first_name ?? firstName.state.meta.errors[0]?.message,
            last_name: serverErrors.last_name ?? lastName.state.meta.errors[0]?.message,
            form: serverErrors.form,
        },
        fields: {
            first_name: fieldProps('first_name'),
            last_name: fieldProps('last_name'),
        },
        handleSubmit,
        reset,
    };
}
