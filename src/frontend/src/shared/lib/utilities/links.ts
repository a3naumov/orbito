export function copyLink(href: string) {
    if (navigator.clipboard) {
        void navigator.clipboard
            .writeText(new URL(href, window.location.href).href)
            .catch(() => {});
    }
}
