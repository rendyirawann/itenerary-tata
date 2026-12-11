import js from '@eslint/js';
import globals from 'globals';

/** ESLint untuk JS aplikasi (resources/js) dan service worker. */
export default [
    {
        ignores: ['public/build/**', 'public/assets/**', 'vendor/**', 'node_modules/**', 'storage/**'],
    },
    js.configs.recommended,
    {
        files: ['resources/js/**/*.js'],
        languageOptions: {
            ecmaVersion: 2022,
            sourceType: 'module',
            globals: { ...globals.browser },
        },
        rules: {
            'no-console': ['error', { allow: ['warn', 'error'] }],
            'no-unused-vars': ['error', { argsIgnorePattern: '^_' }],
            eqeqeq: ['error', 'smart'],
            'prefer-const': 'error',
        },
    },
    {
        files: ['public/sw.js'],
        languageOptions: {
            ecmaVersion: 2022,
            sourceType: 'script',
            globals: { ...globals.serviceworker },
        },
    },
    {
        files: ['*.config.js'],
        languageOptions: { sourceType: 'module', globals: { ...globals.node } },
    },
];
