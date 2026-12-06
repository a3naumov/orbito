import { useQuery } from '@tanstack/react-query';
import { currentUserQuery } from '../queries';

export function useCurrentUser() {
    const { data } = useQuery({ ...currentUserQuery(), enabled: false });

    return data;
}
