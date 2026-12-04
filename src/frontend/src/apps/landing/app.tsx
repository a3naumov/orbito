import { BrowserRouter } from 'react-router';
import { LandingPage } from './modules/home';

export default function App() {
    return (
        <BrowserRouter>
            <LandingPage signInHref="/demo/sign-in" signUpHref="/demo/sign-up" />
        </BrowserRouter>
    );
}
