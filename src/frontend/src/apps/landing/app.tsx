import { BrowserRouter } from 'react-router';
import { LandingPage } from './modules/home';

export default function App() {
    return (
        <BrowserRouter>
            <LandingPage signInHref="/workspace/sign-in" signUpHref="/workspace/sign-up" />
        </BrowserRouter>
    );
}
