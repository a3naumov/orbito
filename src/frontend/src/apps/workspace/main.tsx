import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { configureApiAuthorization } from '@/shared/api';
import './styles.css';
import App from './app';
import { authSession } from './modules/auth';

const root = document.getElementById('root');

if (root === null) {
    throw new Error('Missing #root element');
}

configureApiAuthorization(authSession.apiAuthorization);

createRoot(root).render(
    <StrictMode>
        <App />
    </StrictMode>,
);
