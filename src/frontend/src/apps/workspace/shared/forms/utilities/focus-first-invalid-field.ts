export function focusFirstInvalidField<Field extends string>(
    form: HTMLFormElement | null,
    fields: readonly Field[],
    hasError: (field: Field) => boolean,
) {
    const field = fields.find(hasError);
    const input = field && form?.elements.namedItem(field);

    if (input instanceof HTMLElement) {
        input.focus();
    }
}
