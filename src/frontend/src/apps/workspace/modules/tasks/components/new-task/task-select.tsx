import type { PickerProps } from './options';
import { useState } from 'react';
import { Field } from '@/apps/workspace/shared/workspace-ui';
import { Select, SelectTrigger, SelectValue, SelectContent, SelectItem } from '@/shared/ui';
import { PickerValue } from './picker-value';
import { OptionText } from './option-text';

export function TaskSelect({ label, id, icon, options, initial }: PickerProps) {
    const [value, setValue] = useState(initial);
    const current = options.find((option) => option.value === value);

    return (
        <Field label={label} id={id}>
            <Select value={value} onValueChange={setValue}>
                <SelectTrigger id={id} className="task-picker-trigger task-select-trigger">
                    <SelectValue>
                        <PickerValue icon={current?.fieldIcon ?? icon}>
                            {current?.label}
                        </PickerValue>
                    </SelectValue>
                </SelectTrigger>
                <SelectContent
                    className="task-picker-popup task-select-popup"
                    data-picker={id}
                    position="popper"
                    align="start"
                    sideOffset={6}
                    collisionPadding={12}
                >
                    {options.map((option) => (
                        <SelectItem
                            key={option.value}
                            value={option.value}
                            textValue={option.label}
                            className="task-picker-option"
                        >
                            <OptionText option={option} />
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </Field>
    );
}
