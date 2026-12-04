import { AuthPage } from '../../components';
import type { AuthNavigation } from '../../contracts';

export function SignInPage(navigation: AuthNavigation) {
    return <AuthPage {...navigation} mode="sign-in" />;
}
