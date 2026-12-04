import axios from 'axios';
import type { CreateAxiosDefaults } from 'axios';

const apiDefaults: CreateAxiosDefaults = {
    baseURL: '/api',
    headers: { Accept: 'application/json' },
    withCredentials: true,
    timeout: 15_000,
};

export const apiClient = axios.create(apiDefaults);
export const publicApiClient = axios.create(apiDefaults);
