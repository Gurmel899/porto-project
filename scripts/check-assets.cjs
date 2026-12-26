#!/usr/bin/env node
'use strict';

const fs = require('node:fs');
const path = require('node:path');
const { spawnSync } = require('node:child_process');

const root = path.resolve(__dirname, '..');
const publicDir = path.join(root, 'public');
const viewsDir = path.join(root, 'resources', 'views');
const errors = [];
const references = new Set();

function filesUnder(directory) {
    return fs.readdirSync(directory, { withFileTypes: true })
        .flatMap(entry => entry.isDirectory()
            ? filesUnder(path.join(directory, entry.name))
            : [path.join(directory, entry.name)]);
}

function checkPublicFile(reference, origin) {
    const resolved = path.resolve(publicDir, reference.replace(/^\/+/, ''));
    if (!resolved.startsWith(publicDir + path.sep)) {
        errors.push(`${origin}: invalid public asset path ${reference}`);
        return;
    }
    try {
        const real = fs.realpathSync(resolved);
        if (!real.startsWith(publicDir + path.sep) || !fs.statSync(real).isFile() || fs.statSync(real).size === 0) {
            throw new Error('not a nonempty file inside public/');
        }
        references.add(reference);
    } catch (error) {
        errors.push(`${origin}: invalid or missing asset ${reference} (${error.message})`);
    }
}

for (const filename of filesUnder(viewsDir).filter(name => name.endsWith('.blade.php'))) {
    const origin = path.relative(root, filename);
    const content = fs.readFileSync(filename, 'utf8');
    // Laravel's stock welcome template is not served by this portfolio's routing.
    if (origin === path.join('resources', 'views', 'welcome.blade.php')) continue;
    if (/@vite\s*\(/.test(content)) {
        errors.push(`${origin}: Vite needs a locked frontend build; current release serves static public assets only`);
    }
    for (const match of content.matchAll(/\basset\s*\(\s*(['"])([^'"\r\n]+)\1\s*\)/g)) {
        checkPublicFile(match[2], origin);
    }
}

const scripts = filesUnder(publicDir).filter(name => /\.(?:js|mjs|cjs)$/.test(name));
for (const filename of scripts) {
    const result = spawnSync(process.execPath, ['--check', filename], { encoding: 'utf8' });
    if (result.status !== 0) {
        errors.push(`${path.relative(root, filename)}: JavaScript syntax check failed\n${result.stderr || result.error || ''}`);
    }
}
if (references.size === 0 || scripts.length === 0) {
    errors.push('No static asset references or JavaScript files found; check asset discovery.');
}
if (errors.length) {
    console.error(errors.join('\n'));
    process.exitCode = 1;
} else {
    console.log(`Static asset verification passed: ${references.size} referenced files, ${scripts.length} JavaScript files.`);
}
