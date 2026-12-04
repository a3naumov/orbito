import { useRef, useEffect } from 'react';
import { Search, X } from 'lucide-react';
import { Input } from '@/shared/ui';

export function SearchField({
    placeholder,
    value,
    onChange,
    shortcut = false,
    onFocus,
}: {
    placeholder: string;
    value: string;
    onChange: (value: string) => void;
    shortcut?: boolean;
    onFocus?: () => void;
}) {
    const ref = useRef<HTMLInputElement>(null);

    useEffect(() => {
        if (!shortcut) {
            return undefined;
        }
        function focusSearch(event: KeyboardEvent) {
            const target = event.target;

            if (
                event.key !== '/' ||
                event.metaKey ||
                event.ctrlKey ||
                event.altKey ||
                (target instanceof HTMLElement &&
                    (target.matches('input, textarea, select, [contenteditable]') ||
                        target.closest('[role="dialog"]')))
            ) {
                return;
            }
            event.preventDefault();
            ref.current?.focus();
        }
        window.addEventListener('keydown', focusSearch);

        return () => window.removeEventListener('keydown', focusSearch);
    }, [shortcut]);

    return (
        <div className="search-field">
            <Search className="search-icon" aria-hidden="true" />
            <Input
                ref={ref}
                aria-label={placeholder}
                placeholder={placeholder}
                value={value}
                onFocus={onFocus}
                onChange={(event) => onChange(event.currentTarget.value)}
            />
            {value && (
                <button
                    type="button"
                    className="clear-search"
                    aria-label="Clear search"
                    onClick={() => {
                        onChange('');
                        ref.current?.focus();
                    }}
                >
                    <X />
                </button>
            )}
            {!value && shortcut && <kbd>/</kbd>}
        </div>
    );
}
