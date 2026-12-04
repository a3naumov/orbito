import { defineConfig } from 'oxlint';

const bracesOnly = process.env.ORBITO_FORMAT_BRACES_ONLY === '1';

export default defineConfig({
    categories: { correctness: 'off' },
    ...(bracesOnly
        ? {}
        : { jsPlugins: [{ name: 'stylistic', specifier: '@stylistic/eslint-plugin' }] }),
    rules: {
        'eslint/curly': ['error', 'all'],
        ...(bracesOnly
            ? {}
            : {
                  'stylistic/padding-line-between-statements': [
                      'error',
                      {
                          blankLine: 'always',
                          prev: '*',
                          next: ['if', 'for', 'while', 'do', 'switch', 'try', 'return'],
                      },
                  ],
              }),
    },
});
