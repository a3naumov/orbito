import type { PreviewTask } from '../../contracts';
import { useNavigate, Link } from 'react-router';
import { useState } from 'react';
import { Brand, Input, Button } from '@/shared/ui';
import { Field } from '@/apps/workspace/shared/workspace-ui';
import { EyeOff, Eye, ArrowLeft } from 'lucide-react';
import { ReleasePreview } from './release-preview';
import './auth.css';

export function AuthPage({
    mode,
    homeHref,
    alternateHref,
    demoHref,
    tasks,
}: {
    mode: 'sign-in' | 'sign-up';
    homeHref: string;
    alternateHref: string;
    demoHref: string;
    tasks: PreviewTask[];
}) {
    const navigate = useNavigate();
    const [showPassword, setShowPassword] = useState(false);
    const isSignIn = mode === 'sign-in';
    const action = isSignIn ? 'Sign in' : 'Create account';

    return (
        <main className="auth-page">
            <div className="auth-side">
                <header>
                    <Brand to={homeHref} />
                </header>
                <div className="auth-placement">
                    <form
                        key={mode}
                        className="auth-form"
                        onSubmit={(event) => {
                            event.preventDefault();
                            void navigate(demoHref);
                        }}
                    >
                        <h1>{isSignIn ? 'Welcome back' : 'Create your account'}</h1>
                        {isSignIn && (
                            <p className="auth-intro">Sign in to your Orbito workspace.</p>
                        )}
                        {!isSignIn && (
                            <Field label="Full name" id="auth-name">
                                <Input
                                    autoComplete="name"
                                    id="auth-name"
                                    name="name"
                                    placeholder="Your name"
                                    required
                                />
                            </Field>
                        )}
                        <Field label="Email address" id="auth-email">
                            <Input
                                type="email"
                                autoComplete="email"
                                id="auth-email"
                                name="email"
                                placeholder="you@example.com"
                                required
                            />
                        </Field>
                        <div className="auth-password">
                            {isSignIn && (
                                <button type="button" className="text-action forgot-password">
                                    Forgot password?
                                </button>
                            )}
                            <Field label="Password" id="auth-password">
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
                            </Field>
                        </div>
                        <Button className="auth-submit" type="submit">
                            {action}
                        </Button>
                        <p className="auth-alternate">
                            {isSignIn ? 'New to Orbito?' : 'Already have an account?'}{' '}
                            <Link to={alternateHref} onClick={() => setShowPassword(false)}>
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
            <ReleasePreview isSignIn={isSignIn} tasks={tasks} />
        </main>
    );
}
