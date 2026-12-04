import type { AuthNavigation } from '../../contracts';
import { Link } from 'react-router';
import { useState } from 'react';
import { Brand, Input, Button } from '@/shared/ui';
import { EyeOff, Eye, ArrowLeft } from 'lucide-react';
import { AuthField } from '../auth-field';
import { ReleasePreview } from '../release-preview';
import './styles.css';

export function AuthPage({
    mode,
    homeHref,
    alternateHref,
}: AuthNavigation & { mode: 'sign-in' | 'sign-up' }) {
    const [showPassword, setShowPassword] = useState(false);
    const isSignIn = mode === 'sign-in';
    const action = isSignIn ? 'Sign in' : 'Create account';

    return (
        <main className="auth-page">
            <div className="auth-side">
                <header>
                    <Brand href={homeHref} />
                </header>
                <div className="auth-placement">
                    <form className="auth-form" onSubmit={(event) => event.preventDefault()}>
                        <h1>{isSignIn ? 'Welcome back' : 'Create your account'}</h1>
                        {isSignIn && (
                            <p className="auth-intro">Sign in to your Orbito workspace.</p>
                        )}
                        {!isSignIn && (
                            <AuthField label="Full name" id="auth-name">
                                <Input
                                    autoComplete="name"
                                    id="auth-name"
                                    name="name"
                                    placeholder="Your name"
                                    required
                                />
                            </AuthField>
                        )}
                        <AuthField label="Email address" id="auth-email">
                            <Input
                                type="email"
                                autoComplete="email"
                                id="auth-email"
                                name="email"
                                placeholder="you@example.com"
                                required
                            />
                        </AuthField>
                        <div className="auth-password">
                            {isSignIn && (
                                <button type="button" className="forgot-password">
                                    Forgot password?
                                </button>
                            )}
                            <AuthField label="Password" id="auth-password">
                                <div className="password-input">
                                    <Input
                                        autoComplete={
                                            isSignIn ? 'current-password' : 'new-password'
                                        }
                                        id="auth-password"
                                        name="password"
                                        type={showPassword ? 'text' : 'password'}
                                        placeholder={
                                            isSignIn ? 'Enter your password' : 'Create a password'
                                        }
                                        required
                                    />
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon-sm"
                                        className="icon-button"
                                        aria-label={
                                            showPassword ? 'Hide password' : 'Show password'
                                        }
                                        aria-pressed={showPassword}
                                        onClick={() => setShowPassword((previous) => !previous)}
                                    >
                                        {showPassword ? <EyeOff /> : <Eye />}
                                    </Button>
                                </div>
                            </AuthField>
                        </div>
                        <Button className="auth-submit" type="submit">
                            {action}
                        </Button>
                        <p className="auth-alternate">
                            {isSignIn ? 'New to Orbito?' : 'Already have an account?'}{' '}
                            <Link to={alternateHref}>
                                {isSignIn ? 'Create an account' : 'Sign in'}
                            </Link>
                        </p>
                    </form>
                </div>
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
