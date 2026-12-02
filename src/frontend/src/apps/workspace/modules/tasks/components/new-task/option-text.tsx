import type { Option } from './options';

export function OptionText({ option }: { option: Option }) {
    return (
        <span className="task-option-content">
            <span className="task-option-mark" aria-hidden="true">
                {option.mark}
            </span>
            <span>{option.label}</span>
            {option.hint && <small>{option.hint}</small>}
        </span>
    );
}
