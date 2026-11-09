import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import http from 'node:http';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const stylesheet = path.join(root, 'public/assets/css/style.css');
const icons = new Map([
    ['.menu-links a::after', '\u203a'],
    ['.alert-error::before', '\u26a0 '],
    ['.alert-ok::before', '\u2713 '],
    ['.type-card:has(input:checked) .type-title::after', ' \u2713'],
    ['.low-text::before', '\u25bc '],
    ['.cb-card:has(input:checked) .cb-title::after', ' \u2713 Selected'],
    ['.toast-ok::before', '\u2713 '],
    ['.toast-error::before', '\u26a0 '],
    ['.steps li.done::before', '\u2713'],
]);

function decodeCssString(value) {
    return value.replace(/\\([a-f0-9]{1,6})(?:\r\n|[ \t\r\n\f])?|\\([^\r\n\f])/gi,
        (match, hex, character) => hex ? String.fromCodePoint(Number.parseInt(hex, 16)) : character);
}

if (process.argv.includes('--serve')) {
    const server = http.createServer((request, response) => {
        response.setHeader('Cache-Control', 'no-store');
        if (request.url === '/style.css') {
            response.setHeader('Content-Type', 'text/css');
            response.end(readFileSync(stylesheet));
            return;
        }
        if (request.url !== '/') {
            response.writeHead(404).end();
            return;
        }
        response.setHeader('Content-Type', 'text/html; charset=windows-1252');
        response.end(`<!DOCTYPE html>
<html lang="en"><head><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Stylesheet encoding regression</title><link rel="stylesheet" href="/style.css"></head>
<body><main class="wrap"><h1>Stylesheet encoding regression</h1>
<p>The page deliberately uses Windows-1252. The stylesheet must still render its icons correctly.</p>
<nav class="nav"><div class="menu-links"><a href="#settings">Settings</a></div></nav>
<div class="alert alert-ok" role="status">You have been logged out.</div>
<div class="alert alert-error" role="alert">Example warning.</div>
</main></body></html>`);
    });
    server.listen(0, '127.0.0.1', () => {
        console.log(`Encoding fixture: http://127.0.0.1:${server.address().port}/`);
    });
} else {
    const bytes = readFileSync(stylesheet);
    let passed = 0;
    for (const encoding of ['utf-8', 'windows-1252']) {
        const css = new TextDecoder(encoding, { fatal: true }).decode(bytes);
        for (const [selector, expected] of icons) {
            const selectorStart = css.indexOf(`${selector} {`);
            assert.notEqual(selectorStart, -1, `Missing icon selector: ${selector}`);
            const rule = css.slice(selectorStart, css.indexOf('}', selectorStart));
            const content = rule.match(/\bcontent:\s*"((?:\\.|[^"\\])*)"/);
            assert.ok(content, `Missing icon content: ${selector}`);
            assert.equal(decodeCssString(content[1]), expected, `${encoding}: ${selector}`);
            passed++;
        }
    }
    const declaration = Buffer.from('@charset "UTF-8";');
    assert.ok(bytes.subarray(0, declaration.length).equals(declaration),
        'Declare UTF-8 before any comments or rules');
    passed++;
    console.log(`PASS ${passed} stylesheet encoding checks across UTF-8 and Windows-1252`);
}
