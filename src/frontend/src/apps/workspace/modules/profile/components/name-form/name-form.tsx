import { LoaderCircle } from 'lucide-react';
import { useId } from 'react';
import { Button, FormErrorAlert, Input, Label } from '@/shared/ui';
import { nameFields } from './name-form-schema';
import { useNameForm } from './use-name-form';
import type { NameFormProps } from './use-name-form';
import './styles.css';

export function NameForm(props: NameFormProps) {
    const { user, mode } = props;
    const {
        formRef,
        welcoming,
        isPending,
        saved,
        disableSubmit,
        disableCancel,
        errors,
        fields,
        handleSubmit,
        reset,
    } = useNameForm(props);
    const formId = useId();
    const pendingLabel = welcoming ? 'Saving your name…' : 'Saving changes…';

    return (
        <form
            ref={formRef}
            className="user-name-form"
            data-mode={mode}
            noValidate
            onSubmit={handleSubmit}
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
                                autoComplete={autoComplete}
                                placeholder={placeholder}
                                required
                                readOnly={isPending}
                                aria-invalid={error ? true : undefined}
                                aria-describedby={error ? `${id}-error` : undefined}
                                {...fields[name]}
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
                        <Input id={`${formId}-email`} type="email" value={user.email} disabled />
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
                        disabled={disableCancel}
                        onClick={reset}
                    >
                        Cancel
                    </Button>
                )}
                <Button type="submit" disabled={disableSubmit}>
                    {isPending && (
                        <LoaderCircle className="motion-safe:animate-spin" aria-hidden="true" />
                    )}
                    {isPending ? pendingLabel : welcoming ? 'Continue' : 'Save changes'}
                </Button>
            </div>
        </form>
    );
}
