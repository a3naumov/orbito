import { isAxiosError } from 'axios';
import type { InternalAxiosRequestConfig } from 'axios';
import { apiClient } from './api-client';

export interface ApiAuthorization {
    getAccessToken: () => string | undefined;
    refreshAccessToken: () => Promise<string>;
    onAuthorizationFailure: (error: unknown) => void;
}

interface RetryConfig extends InternalAxiosRequestConfig {
    retriedAfterRefresh?: boolean;
}

function attachAccessToken(config: InternalAxiosRequestConfig, token: string | undefined) {
    const uri = apiClient.getUri({ ...config, params: null });
    const { pathname } = new URL(uri, 'https://api.invalid');

    if (!/^\/api(?:[/?#]|$)/.test(uri) || (pathname !== '/api' && !pathname.startsWith('/api/'))) {
        throw new Error('The authorized client requires a relative /api URL.');
    }

    if (token) {
        config.headers.set('Authorization', `Bearer ${token}`);
    } else {
        config.headers.delete('Authorization');
    }

    return config;
}

export function configureApiAuthorization(authorization: ApiAuthorization) {
    const requestInterceptor = apiClient.interceptors.request.use((config) =>
        attachAccessToken(config, authorization.getAccessToken()),
    );

    const responseInterceptor = apiClient.interceptors.response.use(
        undefined,
        async (error: unknown) => {
            if (!isAxiosError(error) || error.response?.status !== 401 || !error.config) {
                throw error;
            }

            const config: RetryConfig = error.config;
            const sentAuthorization = config.headers.get('Authorization');
            const currentToken = authorization.getAccessToken();

            if (!sentAuthorization || !currentToken) {
                throw error;
            }

            const tokenIsCurrent = sentAuthorization === `Bearer ${currentToken}`;

            if (config.retriedAfterRefresh) {
                if (tokenIsCurrent) {
                    authorization.onAuthorizationFailure(error);
                }
                throw error;
            }

            config.retriedAfterRefresh = true;

            if (tokenIsCurrent) {
                try {
                    await authorization.refreshAccessToken();
                } catch (refreshError) {
                    if (authorization.getAccessToken() === currentToken) {
                        authorization.onAuthorizationFailure(refreshError);
                    }
                    throw refreshError;
                }
            }

            return apiClient.request(config);
        },
    );

    return () => {
        apiClient.interceptors.request.eject(requestInterceptor);
        apiClient.interceptors.response.eject(responseInterceptor);
    };
}
