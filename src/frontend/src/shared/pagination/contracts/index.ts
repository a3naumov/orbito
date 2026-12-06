export const defaultPagination = { page: 1, pageSize: 20 } as const;
export const maxPage = 2_147_483_647;
export const maxPageSize = 100;

export interface PaginationParams {
    page: number;
    pageSize: number;
}
