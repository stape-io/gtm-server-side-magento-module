#!/usr/bin/env node
// Opens a storefront page as a visitor with Google Consent Mode and prints what happens to `_sbp`.
//
//   node .claude/skills/verify/bin/consent.mjs <path> --out <dir> [--default denied|granted] [--update granted|denied] [--sbp <value>]
//
// --default  consent the page declares before any other script (none: a page without Consent Mode)
// --update   the visitor's choice, sent once the page has loaded
// --sbp      value of an `_sbp` the visitor already has
//
// Browsers do not keep `_sbp` on localhost, so the store must have the base URL
// https://shop.example.test/ (features/gtm-loader.md). The browser opens that host
// and its requests are answered by the store's port.
import http from 'node:http';
import path from 'node:path';
import { capture, open, settle } from './drive.mjs';

const HOST = 'shop.example.test';
const ENDPOINT = '/stape_keeper/id/create';

function fromStore(port, request, cookies) {
    const { pathname, search } = new URL(request.url());
    const body = request.postDataBuffer();
    const headers = {
        ...request.headers(),
        host: HOST,
        'x-forwarded-proto': 'https',
        'accept-encoding': 'identity',
        'content-length': body?.length ?? 0,
        ...(cookies.length ? { cookie: cookies.map((c) => `${c.name}=${c.value}`).join('; ') } : {}),
    };

    return new Promise((resolve, reject) => {
        http.request({ host: 'localhost', port, method: request.method(), path: pathname + search, headers }, (answer) => {
            const chunks = [];
            answer.on('data', (chunk) => chunks.push(chunk));
            answer.on('end', () => {
                const sent = Object.entries(answer.headers).filter(([name]) => !['transfer-encoding', 'connection', 'content-length'].includes(name));
                resolve({
                    status: answer.statusCode,
                    headers: Object.fromEntries(sent.map(([name, value]) => [name, Array.isArray(value) ? value.join('\n') : value])),
                    body: Buffer.concat(chunks),
                });
            });
        }).on('error', reject).end(body);
    });
}

function parseArgs(argv) {
    const [target, ...rest] = argv;
    const options = {};
    for (let i = 0; i < rest.length; i += 2) {
        options[rest[i].replace(/^--/, '')] = rest[i + 1];
    }
    const known = Object.keys(options).every((key) => ['out', 'default', 'update', 'sbp'].includes(key));
    const states = [options.default, options.update].every((state) => [undefined, 'granted', 'denied'].includes(state));
    if (!target?.startsWith('/') || !options.out || !known || !states) {
        console.error('usage: consent.mjs <path> --out <dir> [--default denied|granted] [--update granted|denied] [--sbp <value>]');
        process.exit(2);
    }

    return { target, ...options };
}

const args = parseArgs(process.argv.slice(2));
const { env, browser, context, page, pushes, scripts } = await open();
const requests = [];

const sbp = async () => (await context.cookies(`https://${HOST}/`)).filter((c) => c.name === '_sbp');
const report = async (when) => {
    const found = await sbp();
    console.log(`${when}: _sbp ${found.map((c) => `${c.value} (domain ${c.domain})`).join(', ') || 'none'}, requests to ${ENDPOINT}: ${requests.join(', ') || 'none'}`);
};
const consent = (command, state) => page.evaluate(([name, value]) => {
    window.dataLayer = window.dataLayer || [];
    (function () {
        window.dataLayer.push(arguments);
    })('consent', name, { ad_storage: value, ad_user_data: value, ad_personalization: value, analytics_storage: value });
}, [command, state]);

try {
    await context.route(`https://${HOST}/**`, async (route) => {
        const request = route.request();
        const answer = await fromStore(new URL(env.storefront).port, request, await context.cookies(request.url()));
        if (new URL(request.url()).pathname === ENDPOINT) {
            requests.push(`${request.method()} ${answer.status}`);
        }
        await route.fulfill(answer).catch(() => {});
    });
    if (args.default) {
        await context.addInitScript((state) => {
            window.dataLayer = window.dataLayer || [];
            (function () {
                window.dataLayer.push(arguments);
            })('consent', 'default', { ad_storage: state, ad_user_data: state, ad_personalization: state, analytics_storage: state });
        }, args.default);
    }
    if (args.sbp) {
        await context.addCookies([{ name: '_sbp', value: args.sbp, domain: '.example.test', path: '/' }]);
    }

    const answer = await page.goto(`https://${HOST}${args.target}`, { timeout: 180_000 });
    await settle(page, 3000);
    const html = await answer.text();
    console.log(`page: ${answer.status()}, consent reader ${html.includes('function stapeConsentReader') ? 'printed' : 'not printed'}`);
    await report(args.default ? `default ${args.default}` : 'no consent signal');
    if (args.update) {
        await consent('update', args.update);
        await page.waitForTimeout(3000);
        await report(`update ${args.update}`);
    }
    await capture(page, path.resolve(args.out), 'consent', { pushes, scripts });
} finally {
    await context.unrouteAll({ behavior: 'ignoreErrors' });
    await browser.close();
}
