import { Person as PersonLabel } from '@/shared/ui';
import { personTones } from './person-tones';

export function Person({ name, short = false }: { name: string; short?: boolean }) {
    return <PersonLabel name={name} short={short} tone={personTones.get(name) ?? 'slate'} />;
}
