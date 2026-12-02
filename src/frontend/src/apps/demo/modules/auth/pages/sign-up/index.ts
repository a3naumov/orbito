import { lazy } from 'react';

export const SignUpPage = lazy(() =>
    import('./page').then((page) => ({ default: page.SignUpPage })),
);
