import { lazy } from 'react';

export const SignInPage = lazy(() =>
    import('./page').then((page) => ({ default: page.SignInPage })),
);
