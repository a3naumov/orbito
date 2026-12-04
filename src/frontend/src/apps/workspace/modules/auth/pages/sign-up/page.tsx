import { AuthPage } from '../../components';
import type { AuthNavigation } from '../../contracts';

export function SignUpPage(navigation: AuthNavigation) {
    return <AuthPage {...navigation} mode="sign-up" />;
}
