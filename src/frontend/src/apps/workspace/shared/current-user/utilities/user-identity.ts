import type { CurrentUser } from '../api';

export function userIdentity({ first_name, last_name, email }: CurrentUser) {
    const parts = [first_name, last_name].filter((name) => name !== null);
    const initials = parts.map((name) => Array.from(name)[0]?.toUpperCase()).join(' ');

    return { name: parts.join(' ') || email, initials, email };
}
