import { type DisplayColumn, displayColumns } from './options';
import { Popover, PopoverTrigger, Button, PopoverContent, Checkbox } from '@/shared/ui';
import { Columns3 } from 'lucide-react';

export function ColumnsMenu({
    visible,
    onChange,
}: {
    visible: readonly DisplayColumn[];
    onChange: (columns: DisplayColumn[]) => void;
}) {
    return (
        <Popover>
            <PopoverTrigger asChild>
                <Button
                    variant="outline"
                    size="icon-sm"
                    className="icon-button columns-button"
                    aria-label="Columns"
                >
                    <Columns3 />
                </Button>
            </PopoverTrigger>
            <PopoverContent align="end" className="workspace-popover columns-popover">
                <h2>Visible columns</h2>
                <label className="filter-choice">
                    <Checkbox checked disabled />
                    Task
                </label>
                {displayColumns.map((column) => (
                    <label key={column} className="filter-choice">
                        <Checkbox
                            checked={visible.includes(column)}
                            onCheckedChange={(checked) =>
                                onChange(
                                    checked
                                        ? displayColumns.filter(
                                              (item) => item === column || visible.includes(item),
                                          )
                                        : visible.filter((item) => item !== column),
                                )
                            }
                        />
                        {column}
                    </label>
                ))}
                <div className="filter-footer">
                    <button
                        className="text-action"
                        type="button"
                        onClick={() => onChange([...displayColumns])}
                    >
                        Reset columns
                    </button>
                </div>
            </PopoverContent>
        </Popover>
    );
}
