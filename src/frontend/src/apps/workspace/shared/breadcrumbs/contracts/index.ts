import type { Location, Params, To } from 'react-router';

type BreadcrumbItem = {
    label: string;
    to?: To;
    replace?: boolean;
};

type BreadcrumbContext = {
    location: Location<unknown>;
    params: Params;
};

export type BreadcrumbRoute = {
    path: string;
    items: readonly BreadcrumbItem[] | ((context: BreadcrumbContext) => readonly BreadcrumbItem[]);
    size?: 'tall';
};
