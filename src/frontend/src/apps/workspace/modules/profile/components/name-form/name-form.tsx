import { useField, useForm, useStore } from '@tanstack/react-form';
import { useMutation } from '@tanstack/react-query';
import { LoaderCircle } from 'lucide-react';
import { useId, useRef, useState } from 'react';
import { readNameErrors, updateCurrentUserMutation } from '@/apps/workspace/shared/current-user';
import type { CurrentUser, NameErrors, UserNames } from '@/apps/workspace/shared/current-user';
import { focusFirstInvalidField } from '@/apps/workspace/shared/forms';
import { Button, FormErrorAlert, Input, Label } from '@/shared/ui';
import { nameFields, userNamesSchema } from './name-form-schema';
import './styles.css';

interface NameFormProps {
    user: CurrentUser;
    mode: 'welcome' | 'profile';
    onBeforeSave?: () => void;
    onSaved?: () => void;
}

function namesOf(user: CurrentUser): UserNames {
    return { first_name: user.first_name ?? '', last_name: user.last_name ?? '' };
}

const fieldOrder = nameFields.map(({ name }) => name);

export function NameForm({ user, mode, onBeforeSave, onSaved }: NameFormProps) {
    const [serverErrors, setServerErrors] = useState<NameErrors>({});
    const [saved, setSaved] = useState(false);
    const { mutateAsync } = useMutation(updateCurrentUserMutation);
    const formElement = useRef<HTMLFormElement>(null);
    const formId = useId();
    const welcoming = mode === 'welcome';
    const pendingLabel = welcoming ? 'Saving your name…' : 'Saving changes…';
    const form = useForm({
        defaultValues: namesOf(user),
        validators: { onSubmit: userNamesSchema },
        onSubmitInvalid: ({ formApi }) => {
            setServerErrors({});
            focusFirstInvalidField(formElement.current, fieldOrder, (field) =>
                Boolean(formApi.getFieldMeta(field)?.errors.length),
            );
        },
        onSubmit: async ({ value, formApi }) => {
            const element = formElement.current;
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
    const fields = { first_name: firstName, last_name: lastName };
    const isPending = useStore(form.store, (state) => state.isSubmitting);
    const dirty =
        firstName.state.value.trim() !== user.first_name ||
        lastName.state.value.trim() !== user.last_name;

    return (
        <form
            ref={formElement}
            className="user-name-form"
            data-mode={mode}
            noValidate
            onSubmit={(event) => {
                event.preventDefault();

                if (!form.state.isSubmitting && (welcoming || dirty)) {
                    void form.handleSubmit();
                }
            }}
        >
            {welcoming ? (
                <div className="user-name-heading">
                    <h1>Welcome to Orbito</h1>
                    <p>Add the name your teammates will see on tasks and comments.</p>
                </div>
            ) : (
                <h2>Personal information</h2>
            )}
            {serverErrors.form && (
                <div className="user-name-alert">
                    <FormErrorAlert
                        title={welcoming ? 'Couldn’t save your name' : 'Couldn’t save changes'}
                        description={serverErrors.form}
                    />
                </div>
            )}
            <div className="user-name-fields">
                {nameFields.map(({ name, label, placeholder, autoComplete }) => {
                    const id = `${formId}-${name}`;
                    const field = fields[name];
                    const error = serverErrors[name] ?? field.state.meta.errors[0]?.message;

                    return (
                        <div className="user-name-field" key={name}>
                            <Label htmlFor={id}>{label}</Label>
                            <Input
                                id={id}
                                name={name}
                                autoComplete={autoComplete}
                                placeholder={placeholder}
                                required
                                readOnly={isPending}
                                value={field.state.value}
                                aria-invalid={error ? true : undefined}
                                aria-describedby={error ? `${id}-error` : undefined}
                                onBlur={field.handleBlur}
                                onChange={(event) => {
                                    field.handleChange(event.currentTarget.value);
                                    setServerErrors((previous) => ({
                                        ...previous,
                                        [name]: undefined,
                                        form: undefined,
                                    }));
                                    setSaved(false);
                                }}
                            />
                            {error && (
                                <p id={`${id}-error`} role="alert">
                                    {error}
                                </p>
                            )}
                        </div>
                    );
                })}
                {!welcoming && (
                    <div className="user-name-field">
                        <Label htmlFor={`${formId}-email`}>Email</Label>
                        <Input id={`${formId}-email`} type="email" value={user.email} readOnly />
                    </div>
                )}
            </div>
            <div className="user-name-actions">
                <span role="status" className={isPending ? 'sr-only' : 'user-name-status'}>
                    {isPending ? pendingLabel : saved && !welcoming ? 'Profile updated.' : null}
                </span>
                {!welcoming && (
                    <Button
                        type="button"
                        variant="outline"
                        disabled={isPending || !dirty}
                        onClick={() => {
                            form.reset(namesOf(user));
                            setServerErrors({});
                            setSaved(false);
                        }}
                    >
                        Cancel
                    </Button>
                )}
                <Button type="submit" disabled={isPending || (!welcoming && !dirty)}>
                    {isPending && (
                        <LoaderCircle className="motion-safe:animate-spin" aria-hidden="true" />
                    )}
                    {isPending ? pendingLabel : welcoming ? 'Continue' : 'Save changes'}
                </Button>
            </div>
        </form>
    );
}
