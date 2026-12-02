import { AuthPage } from '../../components/authentication';
import type { AuthIntegration } from '../../contracts';

export function SignUpPage({ signInHref, homeHref, demoHref, tasks }: AuthIntegration) {
    return (
        <AuthPage
            mode="sign-up"
            alternateHref={signInHref}
            homeHref={homeHref}
            demoHref={demoHref}
            tasks={tasks}
        />
    );
}
