import type { PreviewTask } from './preview-task';

export interface AuthIntegration {
    homeHref: string;
    signInHref: string;
    signUpHref: string;
    demoHref: string;
    tasks: PreviewTask[];
}
