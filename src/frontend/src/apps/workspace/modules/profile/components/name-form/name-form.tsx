import { useMutation } from '@tanstack/react-query';
import { LoaderCircle } from 'lucide-react';
import { z } from 'zod';
import { useId, useRef, useState } from 'react';
import type { SubmitEvent } from 'react';
import { readNameErrors, updateCurrentUserMutation } from '@/apps/workspace/shared/current-user';
import type { CurrentUser, NameErrors, UserNames } from '@/apps/workspace/shared/current-user';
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

export function NameForm({ user, mode, onBeforeSave, onSaved }: NameFormProps) {
    const [names, setNames] = useState(() => namesOf(user));
    const [errors, setErrors] = useState<NameErrors>({});
    const [saved, setSaved] = useState(false);
    const { isPending, mutateAsync } = useMutation(updateCurrentUserMutation);
    const submitting = useRef(false);
    const formId = useId();
    const welcoming = mode === 'welcome';
    const dirty =
        names.first_name.trim() !== user.first_name || names.last_name.trim() !== user.last_name;
    const pendingLabel = welcoming ? 'Saving your name…' : 'Saving changes…';

    function showErrors(form: HTMLFormElement, nextErrors: NameErrors) {
        setErrors(nextErrors);
        const field = nameFields.find(({ name }) => nextErrors[name]);
        const input = field && form.elements.namedItem(field.name);

        if (input instanceof HTMLElement) {
            input.focus();
        }
    }

    async function submit(event: SubmitEvent<HTMLFormElement>) {
        event.preventDefault();

        if (submitting.current || (!welcoming && !dirty)) {
            return;
        }

        const form = event.currentTarget;
        const result = userNamesSchema.safeParse(names);

        if (!result.success) {
            const fields = z.flattenError(result.error).fieldErrors;
            showErrors(form, {
                first_name: fields.first_name?.[0],
                last_name: fields.last_name?.[0],
            });

            return;
        }

        submitting.current = true;
        setErrors({});
        setSaved(false);
        onBeforeSave?.();

        try {
            const updated = await mutateAsync(result.data);

            if (form.isConnected) {
                setNames(namesOf(updated));
                setSaved(true);
                onSaved?.();
            }
        } catch (error) {
            if (form.isConnected) {
                const message = welcoming
                    ? 'Your details are still in the form. Try again in a moment.'
                    : 'Your edits are still in the form. Try saving again in a moment.';
                showErrors(form, readNameErrors(error, message));
            }
        } finally {
            submitting.current = false;
        }
    }

    return (
        <form
            className="user-name-form"
            data-mode={mode}
            noValidate
            onSubmit={(event) => {
                void submit(event);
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
            {errors.form && (
                <div className="user-name-alert">
                    <FormErrorAlert
                        title={welcoming ? 'Couldn’t save your name' : 'Couldn’t save changes'}
                        description={errors.form}
                    />
                </div>
            )}
            <div className="user-name-fields">
                {nameFields.map(({ name, label, placeholder, autoComplete }) => {
                    const id = `${formId}-${name}`;
                    const error = errors[name];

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
                                value={names[name]}
                                aria-invalid={error ? true : undefined}
                                aria-describedby={error ? `${id}-error` : undefined}
                                onChange={(event) => {
                                    const value = event.currentTarget.value;
                                    setNames((previous) => ({ ...previous, [name]: value }));
                                    setErrors((previous) => ({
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
                            setNames(namesOf(user));
                            setErrors({});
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
