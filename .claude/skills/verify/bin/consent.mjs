#!/usr/bin/env node
// Opens a storefront page as a visitor, with or without Google Consent Mode, and records what happens to `_sbp`.
//
//   node .claude/skills/verify/bin/consent.mjs <path> --out <dir> [options]
//
// --default denied|granted  consent the page declares before any other script (none: a page without Consent Mode)
// --update granted|denied   the visitor's choice, sent once the page has loaded; with --tcf, made in the TCF banner
// --sbp <value>             value of an `_sbp` the visitor already has
// --gtm runs                gtm.js reports that Google Tag Manager runs (none: it is blocked)
// --tcf open|silent         an IAB TCF banner on the page, waiting for the visitor or not reporting at all
// --late page|next          a denying default that comes after the first printed line, on this page or on the next one
//
// The store must have the base URL http://shop.example.localhost:<port>/ (features/cookie-keeper.md):
// browsers do not keep `_sbp` on plain localhost.
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { capture, open, settle } from './drive.mjs';

const ENDPOINT = '/stape_keeper/id/create';
const STATES = {
    default: ['denied', 'granted'],
    update: ['granted', 'denied'],
    gtm: ['runs'],
    tcf: ['open', 'silent'],
    late: ['page', 'next'],
};

function parseArgs(argv) {
    const [target, ...rest] = argv;
    const options = {};
    for (let i = 0; i < rest.length; i += 2) {
        options[rest[i].replace(/^--/, '')] = rest[i + 1];
    }
    const known = Object.entries(options).every(([key, value]) => (key in STATES ? STATES[key].includes(value) : ['out', 'sbp'].includes(key)));
    if (!target?.startsWith('/') || !options.out || !known) {
        console.error(fs.readFileSync(fileURLToPath(import.meta.url), 'utf8').split('\n').slice(3, 11).join('\n'));
        process.exit(2);
    }

    return { target, ...options };
}

const inPage = {
    pushConsent: ([command, state]) => {
        window.dataLayer = window.dataLayer || [];
        (function () {
            window.dataLayer.push(arguments);
        })('consent', command, { ad_storage: state, ad_user_data: state, ad_personalization: state, analytics_storage: state });
    },
    reportGtmRunning: () => {
        window.google_tag_manager = {};
        window.addEventListener('load', () => window.dataLayer.push({ event: 'gtm.load', at: Date.now() }));
    },
    installTcfBanner: (state) => {
        const listeners = [];
        const report = (eventStatus, consents) => listeners.forEach((listener) => listener({ gdprApplies: true, eventStatus, purpose: { consents } }, true));
        window.__tcfapi = (command, version, listener) => {
            if (command !== 'addEventListener') {
                throw new Error(`The TCF stand-in does not know ${command}`);
            }
            listeners.push(listener);
            if (state === 'open') {
                report('cmpuishown', {});
            }
        };
        window.chooseInTcfBanner = (choice) => report('useractioncomplete', { 1: choice === 'granted' });
    },
};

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
            const gtmLoad = pushes.find(({ entry }) => entry?.event === 'gtm.load')?.entry.at;
            const wait = (response.request().timing().startTime - gtmLoad) / 1000;
            requests.push(`${response.request().method()} ${response.status()}${gtmLoad ? ` ${wait.toFixed(1)} s after gtm.load` : ''}`);
        }
    });
    if (args.default) {
        await context.addInitScript(inPage.pushConsent, ['default', args.default]);
    }
    if (args.gtm) {
        await context.route('https://www.googletagmanager.com/**', (route) => route.fulfill({ contentType: 'text/javascript', body: `(${inPage.reportGtmRunning})();` }));
    }
    if (args.tcf) {
        await context.addInitScript(inPage.installTcfBanner, args.tcf);
    }
    if (args.sbp) {
        await context.addCookies([{ name: '_sbp', value: args.sbp, domain: '.example.localhost', path: '/', secure: true }]);
    }

    const answer = await page.goto(new URL(args.target, store).href, { timeout: 180_000 });
    await settle(page, 3000);
    const reader = (await answer.text()).includes('function stapeConsentReader');
    print(`page: ${page.url()} ${answer.status()}, consent reader ${reader ? 'printed' : 'not printed'}`);
    if (args.default) {
        await report(`default ${args.default}`);
    } else if (args.tcf) {
        await report(`TCF banner ${args.tcf}`);
    } else {
        await report('no consent signal');
    }
    if (args.update) {
        if (args.tcf) {
            await page.evaluate((choice) => window.chooseInTcfBanner(choice), args.update);
        } else {
            await page.evaluate(inPage.pushConsent, ['update', args.update]);
        }
        await page.waitForTimeout(3000);
        await report(`${args.tcf ? 'TCF banner' : 'update'} ${args.update}`);
    }
    if (args.late === 'page') {
        await page.evaluate(inPage.pushConsent, ['default', 'denied']);
        await page.waitForTimeout(3000);
        await report('default denied later on the page');
    }
    if (args.late === 'next') {
        await context.addInitScript(inPage.pushConsent, ['default', 'denied']);
        await page.reload({ timeout: 180_000 });
        await settle(page, 3000);
        await report('default denied on the next page');
    }
    await capture(page, args.out, 'consent', { pushes, scripts });
    fs.writeFileSync(path.join(args.out, 'consent.txt'), `${proof.join('\n')}\n`);
} finally {
    await browser.close();
}
