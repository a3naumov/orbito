import { useState } from 'react';
import { Field } from '@/apps/workspace/shared/workspace-ui';
import { Popover, PopoverTrigger, Button, PopoverContent, Calendar } from '@/shared/ui';
import { PickerValue } from './picker-value';
import { CalendarDays } from 'lucide-react';
import { dateDisplay, weekdayDisplay } from './options';

export function DueDatePicker() {
    const id = 'new-task-date';
    const [open, setOpen] = useState(false);
    const [date, setDate] = useState<Date>();

    function chooseDate(value: Date | undefined) {
        setDate(value);
        setOpen(false);
    }

    return (
        <Field label="Due date" id={id}>
            <Popover open={open} onOpenChange={setOpen}>
                <PopoverTrigger asChild>
                    <Button
                        type="button"
                        variant="outline"
                        id={id}
                        className="task-picker-trigger"
                        data-placeholder={!date}
                    >
                        <PickerValue icon={CalendarDays}>
                            {date ? dateDisplay.format(date) : 'Set a date'}
                        </PickerValue>
                    </Button>
                </PopoverTrigger>
                <PopoverContent
                    aria-label="Due date calendar"
                    className="task-picker-popup task-calendar-popup"
                    side="top"
                    align="end"
                    sideOffset={6}
                    collisionPadding={12}
                >
                    <Calendar
                        className="task-calendar"
                        mode="single"
                        selected={date}
                        onSelect={chooseDate}
                        {...(date && { defaultMonth: date })}
                        weekStartsOn={1}
                        showOutsideDays
                        autoFocus
                        formatters={{
                            formatWeekdayName: (day) => weekdayDisplay.format(day).slice(0, 2),
                        }}
                    />
                    <div className="task-calendar-footer">
                        <Button
                            type="button"
                            size="sm"
                            variant="ghost"
                            onClick={() => chooseDate(undefined)}
                        >
                            Clear
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="ghost"
                            onClick={() => chooseDate(new Date())}
                        >
                            Today
                        </Button>
                    </div>
                </PopoverContent>
            </Popover>
        </Field>
    );
}
