import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button, Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/shared/ui';
import { pageItems } from './page-items';
import './styles.css';

const pageSizes = [10, 25, 50, 100];

interface TablePaginationProps {
    page: number;
    pageSize: number;
    totalItems: number;
    itemLabel: 'project' | 'release';
    onPageChange: (page: number) => void;
    onPageSizeChange: (pageSize: number) => void;
}

export function TablePagination({
    page,
    pageSize,
    totalItems,
    itemLabel,
    onPageChange,
    onPageSizeChange,
}: TablePaginationProps) {
    const pageCount = Math.ceil(totalItems / pageSize);
    const firstItem = (page - 1) * pageSize + 1;
    const lastItem = Math.min(page * pageSize, totalItems);
    const items = totalItems === 1 ? itemLabel : `${itemLabel}s`;

    return (
        <div className="table-pagination">
            <span aria-live="polite">
                {totalItems
                    ? `Showing ${firstItem}–${lastItem} of ${totalItems} ${items}`
                    : `0 ${items}`}
            </span>
            <div className="table-pagination-controls">
                <div className="table-pagination-size">
                    <span aria-hidden="true">Rows per page</span>
                    <Select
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
                            {pageSizes.map((size) => (
                                <SelectItem key={size} value={String(size)}>
                                    {size}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>
                <span className="table-pagination-separator" aria-hidden="true" />
                <nav className="table-pagination-pages" aria-label={`Pagination for ${itemLabel}s`}>
                    <Button
                        className="table-pagination-button"
                        type="button"
                        variant="outline"
                        size="icon-sm"
                        aria-label="Previous page"
                        disabled={page <= 1}
                        onClick={() => onPageChange(page - 1)}
                    >
                        <ChevronLeft aria-hidden="true" />
                    </Button>
                    {pageItems(page, pageCount).map((item) =>
                        typeof item === 'number' ? (
                            <Button
                                className="table-pagination-button"
                                key={item}
                                type="button"
                                variant="outline"
                                size="icon-sm"
                                aria-label={`Page ${item}`}
                                aria-current={item === page ? 'page' : undefined}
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
                        disabled={page >= pageCount}
                        onClick={() => onPageChange(page + 1)}
                    >
                        <ChevronRight aria-hidden="true" />
                    </Button>
                </nav>
            </div>
        </div>
    );
}
