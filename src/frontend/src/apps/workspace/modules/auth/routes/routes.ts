import { createElement } from 'react';
import type { RouteObject } from 'react-router';
import type { AuthIntegration } from '../contracts';
import { SignInPage, SignUpPage } from '../pages';

export const authPaths = { signIn: '/sign-in', signUp: '/sign-up' };

export function createAuthRoutes(integration: AuthIntegration): RouteObject[] {
    return [
        { path: authPaths.signIn, element: createElement(SignInPage, integration) },
        { path: authPaths.signUp, element: createElement(SignUpPage, integration) },
    ];
}
