import { AuthPage } from '../../components/authentication';
import type { AuthIntegration } from '../../contracts';

export function SignInPage({ signUpHref, homeHref, demoHref, tasks }: AuthIntegration) {
    return (
        <AuthPage
            mode="sign-in"
            alternateHref={signUpHref}
            homeHref={homeHref}
            demoHref={demoHref}
            tasks={tasks}
        />
    );
}
