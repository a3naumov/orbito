import { Select, SelectTrigger, SelectValue, SelectContent, SelectItem } from '@/shared/ui';

export function ChoiceField({
    id,
    options,
    initial,
    label,
}: {
    id: string;
    options: readonly string[];
    initial: string;
    label?: string;
}) {
    return (
        <Select defaultValue={initial}>
            <SelectTrigger id={id} aria-label={label} className="w-full">
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                {options.map((value) => (
                    <SelectItem key={value} value={value}>
                        {value}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
