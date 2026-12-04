import type { AuthNavigation } from '../../contracts';
import { Link, useLocation, useNavigate } from 'react-router';
import { useRef, useState } from 'react';
import type { SubmitEvent } from 'react';
import { Brand, Button } from '@/shared/ui';
import { EyeOff, Eye, ArrowLeft, CircleAlert, LoaderCircle } from 'lucide-react';
import { authApi, readAuthErrors } from '../../api';
import type { AuthErrors } from '../../api';
import { authSession } from '../../session';
import { AuthField } from '../auth-field';
import { ReleasePreview } from '../release-preview';
import { signInSchema, signUpSchema } from './credentials-schema';
import './styles.css';

export function AuthPage({
    mode,
    homeHref,
    alternateHref,
}: AuthNavigation & { mode: 'sign-in' | 'sign-up' }) {
    const [showPassword, setShowPassword] = useState(false);
    const [errors, setErrors] = useState<AuthErrors>({});
    const [pending, setPending] = useState(false);
    const submitting = useRef(false);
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

    function reportErrors(form: HTMLFormElement, nextErrors: AuthErrors) {
        setErrors(nextErrors);
        const firstField = (['email', 'password', 'passwordConfirmation'] as const).find(
            (field) => nextErrors[field],
        );

        if (firstField) {
            form.querySelector<HTMLInputElement>(`[name="${firstField}"]`)?.focus();
        }
    }

    async function submit(event: SubmitEvent<HTMLFormElement>) {
        event.preventDefault();

        if (submitting.current) {
            return;
        }

        const form = event.currentTarget;
        const fields = Object.fromEntries(new FormData(form));
        const result = isSignIn ? signInSchema.safeParse(fields) : signUpSchema.safeParse(fields);

        if (!result.success) {
            const nextErrors: AuthErrors = {};

            for (const {
                path: [field],
                message,
            } of result.error.issues) {
                if (field === 'email' || field === 'password' || field === 'passwordConfirmation') {
                    nextErrors[field] ??= message;
                }
            }
            reportErrors(form, nextErrors);

            return;
        }

        submitting.current = true;
        setPending(true);
        setErrors({});
        const { email, password } = result.data;
        let registered = false;

        try {
            if (!isSignIn) {
                await authApi.register({ email, password });
                registered = true;
            }
            await authSession.signIn({ email, password });
        } catch (error) {
            if (registered && form.isConnected) {
                void navigate(alternateHref, { replace: true, state: { registeredEmail: email } });
            } else {
                reportErrors(form, readAuthErrors(error, mode));
            }
        } finally {
            submitting.current = false;
            setPending(false);
        }
    }

    return (
        <main className="auth-page">
            <div className="auth-side">
                <div className="auth-placement">
                    <form
                        className="auth-form"
                        noValidate
                        onSubmit={(event) => {
                            void submit(event);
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
                        {errors.form && (
                            <div className="auth-form-error" role="alert">
                                <CircleAlert aria-hidden="true" />
                                <span>{errors.form}</span>
                            </div>
                        )}
                        <AuthField
                            label="Email address"
                            id="auth-email"
                            type="email"
                            autoComplete="email"
                            name="email"
                            placeholder="you@example.com"
                            defaultValue={registeredEmail}
                            readOnly={pending}
                            error={errors.email}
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
                                readOnly={pending}
                                error={errors.password}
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
                                        readOnly={pending}
                                        error={errors.passwordConfirmation}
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
