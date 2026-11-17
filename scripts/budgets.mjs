#!/usr/bin/env node
/**
 * Performance budgets of the public homepage, measured from the Vite manifest (Phase 3 contract §10.4).
 *
 * Budgeted (contract definition): the scripts the root view loads for `/` through `@vite` — the entry
 * (resources/js/app.ts) and the page component (resources/js/pages/public/Page.vue) — with all their static imports,
 * and the app stylesheet plus the CSS of those chunks. Reported besides, not budgeted: the same set plus the chunks
 * fetched right after start-up, the Arabic message chunk (awaited before hydration, P3-K) and the hero section (the
 * only section hydrated at once). Sizes are gzip level 9 (`zlib.gzipSync`), not Lighthouse transfer sizes.
 *
 * It also asserts that no other locale's message chunk is reachable through static imports (ADR P3-K: the client
 * downloads only the current locale).
 *
 * Usage (after `npm run build`):   node scripts/budgets.mjs [--json]
 * Exit code 1 when a budget or the single-locale check fails, 2 when the manifest is missing.
 */
import { existsSync, readFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { gzipSync } from 'node:zlib';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const buildDir = join(root, 'public', 'build');
const manifestPath = join(buildDir, 'manifest.json');

const BUDGETS = {
    js: 160 * 1024,
    css: 45 * 1024,
};

const ENTRY = 'resources/js/app.ts';
const STYLESHEET = 'resources/css/app.css';
const PAGE = 'resources/js/pages/public/Page.vue';
const HOME_CHUNKS = [ENTRY, PAGE];
const START_UP_CHUNKS = ['resources/js/i18n/messages/ar.ts', 'resources/js/components/sections/HeroSection.vue'];
const OTHER_LOCALES = ['resources/js/i18n/messages/fr.ts', 'resources/js/i18n/messages/en.ts'];

if (!existsSync(manifestPath)) {
    console.error(`Missing ${manifestPath}: run npm run build first.`);
    process.exit(2);
}

const manifest = JSON.parse(readFileSync(manifestPath, 'utf8'));
const failures = [];

/** Every manifest key reachable from the given keys through static imports. */
function staticClosure(keys) {
    const seen = new Set();
    const queue = [...keys];

    while (queue.length > 0) {
        const key = queue.shift();

        if (seen.has(key)) {
            continue;
        }

        if (!manifest[key]) {
            failures.push(`The manifest has no chunk for ${key}.`);
            continue;
        }

        seen.add(key);
        queue.push(...(manifest[key].imports ?? []));
    }

    return seen;
}

const gzipSize = (file) => gzipSync(readFileSync(join(buildDir, file)), { level: 9 }).length;
const kib = (bytes) => `${(bytes / 1024).toFixed(1)} KiB`;

const chunks = staticClosure(HOME_CHUNKS);
const jsFiles = new Set();
const cssFiles = new Set(manifest[STYLESHEET] ? [manifest[STYLESHEET].file] : []);

if (!manifest[STYLESHEET]) {
    failures.push(`The manifest has no entry for ${STYLESHEET}.`);
}

for (const key of chunks) {
    const chunk = manifest[key];

    if (chunk.file.endsWith('.js')) {
        jsFiles.add(chunk.file);
    }

    for (const css of chunk.css ?? []) {
        cssFiles.add(css);
    }
}

const rows = [...jsFiles, ...cssFiles].map((file) => ({ file, gzip: gzipSize(file) }));

// Informational: the start-up chunks not already counted.
const startUpFiles = new Set();

for (const key of staticClosure([...HOME_CHUNKS, ...START_UP_CHUNKS])) {
    if (manifest[key].file.endsWith('.js') && !jsFiles.has(manifest[key].file)) {
        startUpFiles.add(manifest[key].file);
    }
}

const startUpJs = [...startUpFiles].reduce((sum, file) => sum + gzipSize(file), 0);
const total = (extension) => rows.filter((row) => row.file.endsWith(extension)).reduce((sum, row) => sum + row.gzip, 0);
const totals = { js: total('.js'), css: total('.css') };

for (const [kind, limit] of Object.entries(BUDGETS)) {
    if (totals[kind] > limit) {
        failures.push(
            `Initial ${kind.toUpperCase()} on / is ${kib(totals[kind])} gzip, over the ${kib(limit)} budget.`,
        );
    }
}

// P3-K: neither the entry nor the page component may statically pull in another locale's messages.
const entryClosure = staticClosure([ENTRY, PAGE]);

for (const locale of OTHER_LOCALES) {
    if (chunks.has(locale) || entryClosure.has(locale)) {
        failures.push(`${locale} is a static import of the homepage: only the current locale may load (P3-K).`);
    }
}

for (const locale of ['resources/js/i18n/messages/ar.ts', ...OTHER_LOCALES]) {
    if (entryClosure.has(locale)) {
        failures.push(`${locale} is bundled into the entry: each locale must be its own dynamic chunk (P3-K).`);
    }
}

if (process.argv.includes('--json')) {
    console.log(
        JSON.stringify(
            { budgets: BUDGETS, totals, withStartUpChunks: totals.js + startUpJs, files: rows, failures },
            null,
            2,
        ),
    );
} else {
    for (const row of rows.sort((a, b) => b.gzip - a.gzip)) {
        console.log(`${kib(row.gzip).padStart(10)}  ${row.file}`);
    }

    console.log(`\nInitial JS on /:  ${kib(totals.js)} gzip (budget ${kib(BUDGETS.js)})`);
    console.log(`Initial CSS on /: ${kib(totals.css)} gzip (budget ${kib(BUDGETS.css)})`);
    console.log(`With the Arabic messages and the hero chunk (not budgeted): ${kib(totals.js + startUpJs)} gzip JS`);
    console.log(failures.length === 0 ? 'Budgets met; one locale per page load.' : `\n${failures.join('\n')}`);
}

process.exit(failures.length === 0 ? 0 : 1);
