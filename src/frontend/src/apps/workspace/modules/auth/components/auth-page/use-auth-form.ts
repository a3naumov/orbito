import { useField, useForm, useStore } from '@tanstack/react-form';
import { useRef, useState } from 'react';
import type { ChangeEvent, SubmitEvent } from 'react';
import { useLocation, useNavigate } from 'react-router';
import { focusFirstInvalidField } from '@/apps/workspace/shared/forms';
import { authApi, readAuthErrors } from '../../api';
import type { AuthErrors } from '../../api';
import type { AuthNavigation } from '../../contracts';
import { authSession } from '../../session';
import { signInFormSchema, signUpSchema } from './credentials-schema';

export type AuthMode = 'sign-in' | 'sign-up';

const fieldOrder = ['email', 'password', 'passwordConfirmation'] as const;
type AuthFieldName = (typeof fieldOrder)[number];

export function useAuthForm(mode: AuthMode, alternateHref: AuthNavigation['alternateHref']) {
    const [serverErrors, setServerErrors] = useState<AuthErrors>({});
    const formRef = useRef<HTMLFormElement>(null);
    const navigate = useNavigate();
    const navigationState: unknown = useLocation().state;
    const isSignIn = mode === 'sign-in';
    const registeredEmail =
        isSignIn &&
        navigationState &&
        typeof navigationState === 'object' &&
        'registeredEmail' in navigationState &&
        typeof navigationState.registeredEmail === 'string'
            ? navigationState.registeredEmail
            : undefined;

    const schema = isSignIn ? signInFormSchema : signUpSchema;
    const form = useForm({
        defaultValues: { email: registeredEmail ?? '', password: '', passwordConfirmation: '' },
        validators: { onSubmit: schema },
        onSubmitInvalid: ({ formApi }) => {
            setServerErrors({});
            focusFirstInvalidField(formRef.current, fieldOrder, (field) =>
                Boolean(formApi.getFieldMeta(field)?.errors.length),
            );
        },
        onSubmit: async ({ value }) => {
            const element = formRef.current;
            const { email, password } = schema.parse(value);
            let registered = false;
            setServerErrors({});

            try {
                if (!isSignIn) {
                    await authApi.register({ email, password });
                    registered = true;
                }

                await authSession.signIn({ email, password });
            } catch (error) {
                if (element?.isConnected) {
                    if (registered) {
                        void navigate(alternateHref, {
                            replace: true,
                            state: { registeredEmail: email },
                        });
                    } else {
                        const nextErrors = readAuthErrors(error, mode);
                        setServerErrors(nextErrors);
                        focusFirstInvalidField(element, fieldOrder, (field) =>
                            Boolean(nextErrors[field]),
                        );
                    }
                }
            }
        },
    });
    const email = useField({ form, name: 'email' });
    const password = useField({ form, name: 'password' });
    const confirmation = useField({ form, name: 'passwordConfirmation' });
    const controls = { email, password, passwordConfirmation: confirmation };
    const isPending = useStore(form.store, (state) => state.isSubmitting);

    function fieldProps(name: AuthFieldName) {
        const field = controls[name];

        return {
            name,
            value: field.state.value,
            error: serverErrors[name] ?? field.state.meta.errors[0]?.message,
            onChange: (event: ChangeEvent<HTMLInputElement>) => {
                field.handleChange(event.currentTarget.value);
            },
            onBlur: field.handleBlur,
        };
    }

    function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
        event.preventDefault();

        if (form.state.isSubmitting) {
            return;
        }

        // A password manager can fill the DOM without firing a change event.
        const values = new FormData(event.currentTarget);

        for (const field of fieldOrder) {
            const value = values.get(field);

            if (typeof value === 'string' && form.getFieldValue(field) !== value) {
                form.setFieldValue(field, value, { dontUpdateMeta: true, dontValidate: true });
            }
        }

        void form.handleSubmit();
    }

    return {
        formRef,
        isSignIn,
        registeredEmail,
        isPending,
        formError: serverErrors.form,
        fields: {
            email: fieldProps('email'),
            password: fieldProps('password'),
            passwordConfirmation: fieldProps('passwordConfirmation'),
        },
        handleSubmit,
    };
}
