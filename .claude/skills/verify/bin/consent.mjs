#!/usr/bin/env node
// Opens a storefront page as a visitor with Google Consent Mode and records what happens to `_sbp`.
//
//   node .claude/skills/verify/bin/consent.mjs <path> --out <dir> [--default denied|granted] [--update granted|denied] [--sbp <value>]
//
// --default  consent the page declares before any other script (none: a page without Consent Mode)
// --update   the visitor's choice, sent once the page has loaded
// --sbp      value of an `_sbp` the visitor already has
//
// The store must have the base URL http://shop.example.localhost:<port>/ (features/gtm-loader.md):
// browsers do not keep `_sbp` on plain localhost.
import fs from 'node:fs';
import path from 'node:path';
import { capture, open, settle } from './drive.mjs';

const ENDPOINT = '/stape_keeper/id/create';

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

// Runs in the page.
function pushConsent([command, state]) {
    window.dataLayer = window.dataLayer || [];
    (function () {
        window.dataLayer.push(arguments);
    })('consent', command, { ad_storage: state, ad_user_data: state, ad_personalization: state, analytics_storage: state });
}

const args = parseArgs(process.argv.slice(2));
const { env, browser, context, page, pushes, scripts } = await open();
const store = new URL(env.storefront);
store.hostname = 'shop.example.localhost';
const proof = [];
const requests = [];

const print = (line) => {
    proof.push(line);
    console.log(line);
};
const report = async (when) => {
    const cookies = (await context.cookies(store.href)).filter((c) => c.name === '_sbp');
    print(`${when}: _sbp ${cookies.map((c) => `${c.value} (${c.domain})`).join(', ') || 'none'}, endpoint requests: ${requests.join(', ') || 'none'}`);
};

try {
    context.on('response', (response) => {
        if (new URL(response.url()).pathname === ENDPOINT) {
            requests.push(`${response.request().method()} ${response.status()}`);
        }
    });
    if (args.default) {
        await context.addInitScript(pushConsent, ['default', args.default]);
    }
    if (args.sbp) {
        await context.addCookies([{ name: '_sbp', value: args.sbp, domain: '.example.localhost', path: '/', secure: true }]);
    }

    const answer = await page.goto(new URL(args.target, store).href, { timeout: 180_000 });
    await settle(page, 3000);
    const reader = (await answer.text()).includes('function stapeConsentReader');
    print(`page: ${page.url()} ${answer.status()}, consent reader ${reader ? 'printed' : 'not printed'}`);
    await report(args.default ? `default ${args.default}` : 'no consent signal');
    if (args.update) {
        await page.evaluate(pushConsent, ['update', args.update]);
        await page.waitForTimeout(3000);
        await report(`update ${args.update}`);
    }
    await capture(page, args.out, 'consent', { pushes, scripts });
    fs.writeFileSync(path.join(args.out, 'consent.txt'), `${proof.join('\n')}\n`);
} finally {
    await browser.close();
}
