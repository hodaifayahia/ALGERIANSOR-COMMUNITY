/**
 * ESLint flat config for the Vue 3 + TypeScript front end (resources/js).
 *
 *   npx eslint resources/js          lint
 *   npx eslint resources/js --fix    lint and apply the safe fixes
 *
 * Layers, in order (later layers win):
 *   1. eslint-plugin-vue `flat/recommended`: Vue 3 essential + strongly-recommended + recommended rules.
 *   2. @vue/eslint-config-typescript `vueTsConfigs.recommended`: typescript-eslint's recommended rules, applied
 *      to .ts files and to the <script lang="ts"> blocks of .vue files (plain <script> blocks are rejected).
 *   3. The ASR rules below.
 *   4. eslint-config-prettier: switches off every stylistic rule, because Prettier formats the code.
 *
 * ESLint 10 no longer ships @eslint/js, and it is not a dependency of this project, so `eslint:recommended`
 * cannot be extended. `asr/core-rules` re-enables the part of it that TypeScript does not already enforce.
 * Undefined identifiers are reported by TypeScript (vue-tsc), which is why `no-undef` is not enabled.
 */
import { vueTsConfigs, withVueTs } from '@vue/eslint-config-typescript';
import prettier from 'eslint-config-prettier/flat';
import { globalIgnores } from 'eslint/config';
import vue from 'eslint-plugin-vue';

export default withVueTs(
    { rootDir: import.meta.dirname },

    // Patterns end with "/**" so that the .vue file scan of @vue/eslint-config-typescript skips these folders too.
    globalIgnores(
        [
            'vendor/**',
            'node_modules/**',
            'public/**',
            'bootstrap/ssr/**',
            'bootstrap/cache/**',
            'storage/**',
            'coverage/**',
        ],
        'asr/ignores',
    ),

    {
        name: 'asr/files-to-lint',
        files: ['**/*.{js,mjs,cjs,ts,mts,cts,vue}'],
    },

    vue.configs['flat/recommended'],
    vueTsConfigs.recommended,

    {
        name: 'asr/core-rules',
        rules: {
            'for-direction': 'error',
            'no-async-promise-executor': 'error',
            'no-case-declarations': 'error',
            'no-compare-neg-zero': 'error',
            'no-cond-assign': 'error',
            'no-constant-binary-expression': 'error',
            'no-constant-condition': 'error',
            'no-control-regex': 'error',
            'no-debugger': 'error',
            'no-delete-var': 'error',
            'no-dupe-else-if': 'error',
            'no-duplicate-case': 'error',
            'no-empty': 'error',
            'no-empty-character-class': 'error',
            'no-empty-pattern': 'error',
            'no-empty-static-block': 'error',
            'no-ex-assign': 'error',
            'no-extra-boolean-cast': 'error',
            'no-fallthrough': 'error',
            'no-global-assign': 'error',
            'no-invalid-regexp': 'error',
            'no-irregular-whitespace': 'error',
            'no-loss-of-precision': 'error',
            'no-misleading-character-class': 'error',
            'no-nonoctal-decimal-escape': 'error',
            'no-octal': 'error',
            'no-prototype-builtins': 'error',
            'no-regex-spaces': 'error',
            'no-self-assign': 'error',
            'no-shadow-restricted-names': 'error',
            'no-sparse-arrays': 'error',
            'no-unassigned-vars': 'error',
            'no-unsafe-finally': 'error',
            'no-unsafe-optional-chaining': 'error',
            'no-unused-labels': 'error',
            'no-unused-private-class-members': 'error',
            'no-useless-backreference': 'error',
            'no-useless-catch': 'error',
            'no-useless-escape': 'error',
            'require-yield': 'error',
            'use-isnan': 'error',
            'valid-typeof': 'error',
        },
    },

    {
        name: 'asr/typescript-rules',
        rules: {
            // Allowed but visible: some Inertia and third-party typings still need an escape hatch.
            '@typescript-eslint/no-explicit-any': 'warn',
            '@typescript-eslint/no-unused-vars': [
                'error',
                { argsIgnorePattern: '^_', varsIgnorePattern: '^_', caughtErrorsIgnorePattern: '^_' },
            ],
        },
    },

    {
        name: 'asr/vue-rules',
        files: ['**/*.vue'],
        rules: {
            // Inertia pages (Home.vue, Login.vue) and UI primitives (Button.vue) use single-word names.
            'vue/multi-word-component-names': 'off',
            // With type-based props, an optional prop without a default is simply `undefined`.
            'vue/require-default-prop': 'off',
            // Every visible string comes from vue-i18n (golden rule 3). Exceptions: punctuation and symbols.
            'vue/no-bare-strings-in-template': [
                'error',
                {
                    allowlist: [
                        '(',
                        ')',
                        ',',
                        '.',
                        '&',
                        '+',
                        '-',
                        '=',
                        '*',
                        '/',
                        '#',
                        '%',
                        '!',
                        '?',
                        ':',
                        '[',
                        ']',
                        '{',
                        '}',
                        '<',
                        '>',
                        '·',
                        '•',
                        '‐',
                        '–',
                        '—',
                        '−',
                        '|',
                        '©',
                        '…',
                        '/^[\\d\\s.,:%+\\-×]+$/',
                    ],
                },
            ],
        },
    },

    prettier,
);
