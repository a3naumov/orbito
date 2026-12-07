import { EyeOff, Eye, ArrowLeft, CircleAlert, LoaderCircle } from 'lucide-react';
import { useState } from 'react';
import { Link } from 'react-router';
import { Brand, Button } from '@/shared/ui';
import type { AuthNavigation } from '../../contracts';
import { AuthField } from '../auth-field';
import { ReleasePreview } from '../release-preview';
import { useAuthForm } from './use-auth-form';
import type { AuthMode } from './use-auth-form';
import './styles.css';

export function AuthPage({ mode, homeHref, alternateHref }: AuthNavigation & { mode: AuthMode }) {
    const [showPassword, setShowPassword] = useState(false);
    const { formRef, isSignIn, registeredEmail, isPending, formError, fields, handleSubmit } =
        useAuthForm(mode, alternateHref);
    const action = isSignIn ? 'Sign in' : 'Create account';

    return (
        <main className="auth-page">
            <div className="auth-side">
                <div className="auth-placement">
                    <form ref={formRef} className="auth-form" noValidate onSubmit={handleSubmit}>
                        <h1>{isSignIn ? 'Welcome back' : 'Create your account'}</h1>
                        {isSignIn && (
                            <p className="auth-intro">Sign in to your Orbito workspace.</p>
                        )}
                        {registeredEmail && (
                            <p className="auth-intro" role="status">
                                Your account was created. Sign in to continue.
                            </p>
                        )}
                        {formError && (
                            <div className="auth-form-error" role="alert">
                                <CircleAlert aria-hidden="true" />
                                <span>{formError}</span>
                            </div>
                        )}
                        <AuthField
                            label="Email address"
                            id="auth-email"
                            type="email"
                            autoComplete="email"
                            placeholder="you@example.com"
                            readOnly={isPending}
                            required
                            {...fields.email}
                        />
                        <div className="auth-password">
                            <AuthField
                                label="Password"
                                id="auth-password"
                                autoComplete={isSignIn ? 'current-password' : 'new-password'}
                                type={showPassword ? 'text' : 'password'}
                                placeholder={isSignIn ? 'Enter your password' : 'Create a password'}
                                readOnly={isPending}
                                required
                                {...fields.password}
                            />
                            {!isSignIn && (
                                <div className="auth-confirmation">
                                    <AuthField
                                        label="Confirm password"
                                        id="auth-password-confirmation"
                                        autoComplete="new-password"
                                        type="password"
                                        placeholder="Re-enter your password"
                                        readOnly={isPending}
                                        required
                                        {...fields.passwordConfirmation}
                                    />
                                </div>
                            )}
                            <Button
                                className="auth-submit"
                                type="submit"
                                disabled={isPending}
                                aria-busy={isPending}
                            >
                                {isPending && (
                                    <LoaderCircle
                                        className="motion-safe:animate-spin"
                                        aria-hidden="true"
                                    />
                                )}
                                {isPending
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
