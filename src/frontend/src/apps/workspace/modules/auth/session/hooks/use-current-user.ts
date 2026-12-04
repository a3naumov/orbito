import { useQuery } from '@tanstack/react-query';
import { authApi } from '../../api';
import { currentUserQuery } from '../../queries';

export function useCurrentUser() {
    const { data } = useQuery({ ...currentUserQuery(authApi), enabled: false });

    return data;
}
