import { ChevronLeft, ChevronRight, LoaderCircle } from 'lucide-react';
import { Button, Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/shared/ui';
import { pageItems } from './page-items';
import './styles.css';

interface TablePaginationProps {
    page: number;
    pageSize: number;
    total: number;
    pageCount: number;
    pageSizes: readonly number[];
    labels: { singular: string; plural: string };
    disabled?: boolean;
    loadingLabel?: string | undefined;
    onPageChange: (page: number) => void;
    onPageSizeChange: (pageSize: number) => void;
}

export function TablePagination({
    page,
    pageSize,
    total,
    pageCount,
    pageSizes,
    labels,
    disabled = false,
    loadingLabel,
    onPageChange,
    onPageSizeChange,
}: TablePaginationProps) {
    const firstItem = (page - 1) * pageSize + 1;
    const lastItem = Math.min(page * pageSize, total);
    const items = total === 1 ? labels.singular : labels.plural;
    const loading = loadingLabel !== undefined;
    const controlsDisabled = disabled || loading;
    const pages = loading || total === 0 ? [] : pageItems(page, pageCount);
    const sizes = pageSizes.includes(pageSize)
        ? pageSizes
        : [
              ...pageSizes.filter((size) => size < pageSize),
              pageSize,
              ...pageSizes.filter((size) => size > pageSize),
          ];

    return (
        <div className="table-pagination" data-loading={loading || undefined}>
            {loading ? (
                <span className="table-pagination-loading" role="status">
                    <LoaderCircle className="motion-safe:animate-spin" aria-hidden="true" />
                    {loadingLabel}
                </span>
            ) : (
                <span aria-live="polite">
                    {total ? `Showing ${firstItem}–${lastItem} of ${total} ${items}` : `0 ${items}`}
                </span>
            )}
            <div className="table-pagination-controls">
                <div className="table-pagination-size">
                    <span aria-hidden="true">Rows per page</span>
                    <Select
                        disabled={controlsDisabled}
                        value={String(pageSize)}
                        onValueChange={(value) => onPageSizeChange(Number(value))}
                    >
                        <SelectTrigger
                            className="table-pagination-select"
                            aria-label="Rows per page"
                            size="sm"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent
                            className="table-pagination-menu"
                            position="popper"
                            align="start"
                        >
                            {sizes.map((size) => (
                                <SelectItem key={size} value={String(size)}>
                                    {size}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>
                <span className="table-pagination-separator" aria-hidden="true" />
                <nav
                    className="table-pagination-pages"
                    aria-label={`Pagination for ${labels.plural}`}
                >
                    <Button
                        className="table-pagination-button"
                        type="button"
                        variant="outline"
                        size="icon-sm"
                        aria-label="Previous page"
                        disabled={controlsDisabled || page <= 1}
                        onClick={() => onPageChange(page - 1)}
                    >
                        <ChevronLeft aria-hidden="true" />
                    </Button>
                    {loading && (
                        <span className="table-pagination-placeholder" aria-hidden="true" />
                    )}
                    {pages.map((item) =>
                        typeof item === 'number' ? (
                            <Button
                                className="table-pagination-button"
                                key={item}
                                type="button"
                                variant="outline"
                                size="icon-sm"
                                aria-label={`Page ${item}`}
                                aria-current={item === page ? 'page' : undefined}
                                disabled={controlsDisabled}
                                onClick={() => onPageChange(item)}
                            >
                                {item}
                            </Button>
                        ) : (
                            <span className="table-pagination-gap" key={item} aria-hidden="true">
                                …
                            </span>
                        ),
                    )}
                    <Button
                        className="table-pagination-button"
                        type="button"
                        variant="outline"
                        size="icon-sm"
                        aria-label="Next page"
                        disabled={controlsDisabled || total === 0 || page >= pageCount}
                        onClick={() => onPageChange(page + 1)}
                    >
                        <ChevronRight aria-hidden="true" />
                    </Button>
                </nav>
            </div>
        </div>
    );
}
