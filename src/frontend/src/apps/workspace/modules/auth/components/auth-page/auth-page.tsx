import { useField, useForm, useStore } from '@tanstack/react-form';
import type { AuthNavigation } from '../../contracts';
import { Link, useLocation, useNavigate } from 'react-router';
import { useRef, useState } from 'react';
import { focusFirstInvalidField } from '@/apps/workspace/shared/forms';
import { Brand, Button } from '@/shared/ui';
import { EyeOff, Eye, ArrowLeft, CircleAlert, LoaderCircle } from 'lucide-react';
import { authApi, readAuthErrors } from '../../api';
import type { AuthErrors } from '../../api';
import { authSession } from '../../session';
import { AuthField } from '../auth-field';
import { ReleasePreview } from '../release-preview';
import { signInFormSchema, signUpSchema } from './credentials-schema';
import './styles.css';

const fieldOrder = ['email', 'password', 'passwordConfirmation'] as const;

export function AuthPage({
    mode,
    homeHref,
    alternateHref,
}: AuthNavigation & { mode: 'sign-in' | 'sign-up' }) {
    const [showPassword, setShowPassword] = useState(false);
    const [serverErrors, setServerErrors] = useState<AuthErrors>({});
    const formElement = useRef<HTMLFormElement>(null);
    const navigate = useNavigate();
    const navigationState: unknown = useLocation().state;
    const isSignIn = mode === 'sign-in';
    const action = isSignIn ? 'Sign in' : 'Create account';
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
            focusFirstInvalidField(formElement.current, fieldOrder, (field) =>
                Boolean(formApi.getFieldMeta(field)?.errors.length),
            );
        },
        onSubmit: async ({ value }) => {
            const element = formElement.current;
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
    const pending = useStore(form.store, (state) => state.isSubmitting);

    return (
        <main className="auth-page">
            <div className="auth-side">
                <div className="auth-placement">
                    <form
                        ref={formElement}
                        className="auth-form"
                        noValidate
                        onSubmit={(event) => {
                            event.preventDefault();

                            if (form.state.isSubmitting) {
                                return;
                            }

                            // A password manager can fill the DOM without firing a change event.
                            const values = new FormData(event.currentTarget);

                            for (const field of fieldOrder) {
                                const value = values.get(field);

                                if (
                                    typeof value === 'string' &&
                                    form.getFieldValue(field) !== value
                                ) {
                                    form.setFieldValue(field, value, {
                                        dontUpdateMeta: true,
                                        dontValidate: true,
                                    });
                                }
                            }

                            void form.handleSubmit();
                        }}
                    >
                        <h1>{isSignIn ? 'Welcome back' : 'Create your account'}</h1>
                        {isSignIn && (
                            <p className="auth-intro">Sign in to your Orbito workspace.</p>
                        )}
                        {registeredEmail && (
                            <p className="auth-intro" role="status">
                                Your account was created. Sign in to continue.
                            </p>
                        )}
                        {serverErrors.form && (
                            <div className="auth-form-error" role="alert">
                                <CircleAlert aria-hidden="true" />
                                <span>{serverErrors.form}</span>
                            </div>
                        )}
                        <AuthField
                            label="Email address"
                            id="auth-email"
                            type="email"
                            autoComplete="email"
                            name="email"
                            placeholder="you@example.com"
                            value={email.state.value}
                            onChange={(event) => email.handleChange(event.currentTarget.value)}
                            onBlur={email.handleBlur}
                            readOnly={pending}
                            error={serverErrors.email ?? email.state.meta.errors[0]?.message}
                            required
                        />
                        <div className="auth-password">
                            <AuthField
                                label="Password"
                                id="auth-password"
                                autoComplete={isSignIn ? 'current-password' : 'new-password'}
                                name="password"
                                type={showPassword ? 'text' : 'password'}
                                placeholder={isSignIn ? 'Enter your password' : 'Create a password'}
                                value={password.state.value}
                                onChange={(event) =>
                                    password.handleChange(event.currentTarget.value)
                                }
                                onBlur={password.handleBlur}
                                readOnly={pending}
                                error={
                                    serverErrors.password ?? password.state.meta.errors[0]?.message
                                }
                                required
                            />
                            {!isSignIn && (
                                <div className="auth-confirmation">
                                    <AuthField
                                        label="Confirm password"
                                        id="auth-password-confirmation"
                                        autoComplete="new-password"
                                        name="passwordConfirmation"
                                        type="password"
                                        placeholder="Re-enter your password"
                                        value={confirmation.state.value}
                                        onChange={(event) =>
                                            confirmation.handleChange(event.currentTarget.value)
                                        }
                                        onBlur={confirmation.handleBlur}
                                        readOnly={pending}
                                        error={
                                            serverErrors.passwordConfirmation ??
                                            confirmation.state.meta.errors[0]?.message
                                        }
                                        required
                                    />
                                </div>
                            )}
                            <Button
                                className="auth-submit"
                                type="submit"
                                disabled={pending}
                                aria-busy={pending}
                            >
                                {pending && (
                                    <LoaderCircle
                                        className="motion-safe:animate-spin"
                                        aria-hidden="true"
                                    />
                                )}
                                {pending
                                    ? isSignIn
                                        ? 'Signing in…'
                                        : 'Creating account…'
                                    : action}
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon-sm"
                                className="password-toggle"
                                aria-label={showPassword ? 'Hide password' : 'Show password'}
                                aria-pressed={showPassword}
                                onClick={() => setShowPassword((previous) => !previous)}
                            >
                                {showPassword ? <EyeOff /> : <Eye />}
                            </Button>
                            {isSignIn && (
                                <button type="button" className="forgot-password">
                                    Forgot password?
                                </button>
                            )}
                        </div>
                        <p className="auth-alternate">
                            {isSignIn ? 'New to Orbito?' : 'Already have an account?'}{' '}
                            <Link to={alternateHref}>
                                {isSignIn ? 'Create an account' : 'Sign in'}
                            </Link>
                        </p>
                    </form>
                </div>
                <header>
                    <Brand href={homeHref} />
                </header>
                <footer>
                    <a href={homeHref}>
                        <ArrowLeft />
                        Back to website
                    </a>
                </footer>
            </div>
            <ReleasePreview isSignIn={isSignIn} />
        </main>
    );
}
