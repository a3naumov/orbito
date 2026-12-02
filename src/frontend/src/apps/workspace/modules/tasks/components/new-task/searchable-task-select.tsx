import type { PickerProps } from './options';
import { useState } from 'react';
import { Field } from '@/apps/workspace/shared/workspace-ui';
import {
    Popover,
    PopoverTrigger,
    Button,
    PopoverContent,
    Command,
    CommandInput,
    CommandList,
    CommandEmpty,
    CommandItem,
} from '@/shared/ui';
import { PickerValue } from './picker-value';
import { ChevronDown } from 'lucide-react';
import { OptionText } from './option-text';

export function SearchableTaskSelect({
    label,
    id,
    icon,
    options,
    initial,
    placeholder,
}: PickerProps & { placeholder: string }) {
    const [open, setOpen] = useState(false);
    const [value, setValue] = useState(initial);
    const current = options.find((option) => option.value === value);

    return (
        <Field label={label} id={id}>
            <Popover open={open} onOpenChange={setOpen}>
                <PopoverTrigger asChild>
                    <Button type="button" variant="outline" id={id} className="task-picker-trigger">
                        <PickerValue icon={icon}>
                            {current?.fieldValue ?? current?.label}
                        </PickerValue>
                        <ChevronDown className="task-picker-chevron" aria-hidden="true" />
                    </Button>
                </PopoverTrigger>
                <PopoverContent
                    aria-label={label}
                    align="start"
                    sideOffset={6}
                    collisionPadding={12}
                    className="task-picker-popup task-search-popup"
                    data-picker={id}
                >
                    <Command defaultValue={value} label={label}>
                        <CommandInput placeholder={placeholder} aria-label={placeholder} />
                        <CommandList>
                            <CommandEmpty>No matches</CommandEmpty>
                            {options.map((option) => (
                                <CommandItem
                                    key={option.value}
                                    value={option.value}
                                    keywords={[option.label]}
                                    className="task-picker-option"
                                    data-checked={option.value === value}
                                    onSelect={() => {
                                        setValue(option.value);
                                        setOpen(false);
                                    }}
                                >
                                    <OptionText option={option} />
                                </CommandItem>
                            ))}
                        </CommandList>
                    </Command>
                </PopoverContent>
            </Popover>
        </Field>
    );
}
