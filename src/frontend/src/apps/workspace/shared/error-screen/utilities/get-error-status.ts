import { AxiosError, isAxiosError } from 'axios';
import type { ErrorStatus } from '../contracts';

export function getErrorStatus(error: unknown): ErrorStatus {
    if (isAxiosError(error)) {
        const status = error.response?.status;

        if (
            status === 401 ||
            status === 403 ||
            status === 404 ||
            status === 429 ||
            status === 503
        ) {
            return status;
        }

        if (
            !error.response &&
            (error.code === AxiosError.ERR_NETWORK ||
                (typeof window !== 'undefined' && !window.navigator.onLine))
        ) {
            return 'offline';
        }
    }

    return 500;
}
