import { expect, test } from '@playwright/test';

for (const [tableName, path, search, initialSort, nextSort] of [
    ['Projects', '/demo/projects', 'Search by name or key…', 'Name', 'Key'],
    ['Releases', '/demo/projects/atlas/releases', 'Search releases…', 'Release date', 'Name'],
] as const) {
    test(`${tableName} paginates filtered and sorted rows`, async ({ page }) => {
        const items = tableName.toLowerCase();
        await page.goto(path);

        const rows = page.getByRole('table', { name: tableName }).getByRole('row');
        const navigation = page.getByRole('navigation', { name: `Pagination for ${items}` });
        const previous = navigation.getByRole('button', { name: 'Previous page' });
        const next = navigation.getByRole('button', { name: 'Next page' });
        const firstPage = navigation.getByRole('button', { name: 'Page 1', exact: true });
        const secondPage = navigation.getByRole('button', { name: 'Page 2', exact: true });

        await expect(page.getByText(`Showing 1–10 of 17 ${items}`)).toBeVisible();
        await expect(rows).toHaveCount(11);
        await expect(previous).toBeDisabled();
        await next.click();
        await expect(secondPage).toHaveAttribute('aria-current', 'page');
        await expect(page.getByText(`Showing 11–17 of 17 ${items}`)).toBeVisible();
        await expect(rows).toHaveCount(8);
        await expect(next).toBeDisabled();

        await previous.press('Enter');
        await expect(firstPage).toHaveAttribute('aria-current', 'page');
        await secondPage.click();
        await page.getByRole('button', { name: `Sort: ${initialSort}` }).click();
        await page.getByRole('menuitem', { name: nextSort, exact: true }).click();
        await expect(firstPage).toHaveAttribute('aria-current', 'page');

        await secondPage.click();
        await page.getByRole('combobox', { name: 'Rows per page' }).click();
        await page.getByRole('option', { name: '25', exact: true }).click();
        await expect(page.getByText(`Showing 1–17 of 17 ${items}`)).toBeVisible();
        await expect(rows).toHaveCount(18);
        await expect(secondPage).toHaveCount(0);

        await page.getByRole('combobox', { name: 'Rows per page' }).click();
        await page.getByRole('option', { name: '10', exact: true }).click();
        await secondPage.click();
        const searchField = page.getByLabel(search);
        await searchField.fill(tableName === 'Projects' ? 'Atlas' : 'v1.8');
        await expect(firstPage).toHaveAttribute('aria-current', 'page');
        await expect(rows).toHaveCount(2);

        await searchField.fill('no-matching-entries');
        await expect(page.getByText(`0 ${items}`, { exact: true })).toBeVisible();
        await expect(page.getByText(`No matching ${items}`)).toBeVisible();
        await expect(firstPage).toHaveCount(0);
        await expect(previous).toBeDisabled();
        await expect(next).toBeDisabled();
    });
}
