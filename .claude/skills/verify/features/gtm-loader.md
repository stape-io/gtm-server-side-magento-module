# GTM loader

With the module **Active** and a **Web Google Tag Manager ID** set, every storefront page carries the
GTM snippet in `<head>`. It loads `gtm.js` from googletagmanager.com, from the merchant's **Custom
Domain** (the server container URL), or through Stape's **Custom Loader** script when a Stape
container identifier is set. **Cookie Keeper** adds the `_sbp` first-party cookie that the Custom
Loader reads to restore the visitor's identity in Safari.

## Sub-features

- `loader-default` snippet requesting `https://www.googletagmanager.com/gtm.js?id=<web GTM ID>`.
- `loader-custom-domain` the same snippet, served from **Custom Domain**.
- `loader-custom-loader` the Stape Custom Loader snippet (`<domain>/<identifier>.js?...`) when **Custom Loader** is set.
- `cookie-keeper` the `_sbp` cookie set on storefront responses while Cookie Keeper is on and **Wait for marketing consent**
  is No; removed when Cookie Keeper is turned off.
- `cookie-keeper-consent` with **Wait for marketing consent** on, no storefront response sets `_sbp`;
  `POST /stape_keeper/id/create` sets it when the visitor has none. The page carries the consent reader,
  a script before the loader that sends this POST once `ad_storage` is granted, or when Google Tag Manager
  runs and the page gives no consent signal at all, and deletes `_sbp` on a refusal. On a page without
  Google Consent Mode an IAB TCF banner's Purpose 1 stands in for `ad_storage`.
- `loader-off` no snippet and no dataLayer bootstrap while the module is inactive or the ID is empty.

## How to get to it (user POV)

- Merchant: Stores > Configuration > Stape > Stape Conversion Tracking > General: **Active**,
  **Web Google Tag Manager ID**, **Custom Domain**, **Custom Loader**, **Cookie Keeper**,
  **Wait for marketing consent**; Save Config.
- Shopper: open any storefront page; the browser requests the loader script.

## Driving it with drive.mjs

Preconditions:

- Baseline store, doctor all `ok` (baseline ID `GTM-VERIFY1`, no custom domain or loader).

- **Default loader.** `DIR=$($V/verify-env evidence loader-default)`;
  `node $V/drive.mjs storefront / --out "$DIR"` → `$DIR/storefront.scripts.json` contains
  `https://www.googletagmanager.com/gtm.js?id=GTM-VERIFY1`, and the first push is `gtm.js`.
- **Custom domain / Custom Loader / Cookie Keeper.** Change the fields on the settings page
  (`node $V/drive.mjs admin admin/admin/system_config/edit/section/stape_gtm/ --out "$DIR"` shows it;
  a scratch script fills `Custom Domain` with `https://sgtm.example.test` and saves), then capture
  `/` again: `scripts.json` shows the request to the custom domain. With Cookie Keeper on,
  `curl -s -o /dev/null -D - http://localhost:<port>/ | grep -i '^set-cookie: _sbp'` shows the cookie.
  Restore the fields to empty / No afterwards.
- **Wait for marketing consent.** On the settings page fill `Custom Loader` with `abcdefgh`, press
  Tab, set **Cookie Keeper** and **Wait for marketing consent** to Yes, save. With
  `S=http://localhost:<port>` and `DIR=$($V/verify-env evidence cookie-keeper-consent)`:
  - Page and AJAX responses set nothing: `curl -s -o /dev/null -D - "$S/" | grep -ci '^set-cookie: _sbp'`
    → `0`, the same for `/customer/section/load/?sections=cart` and a 404 page, and with
    `-H 'Cookie: _sbp=mine'`.
  - The endpoint sets it: `curl -si -X POST $S/stape_keeper/id/create | grep -iE '^(HTTP|cache-control|set-cookie: _sbp)'`
    → `HTTP/1.1 204 No Content`,
    `Set-Cookie: _sbp=<64 hex>; expires=<date>; Max-Age=63072000; path=/; domain=.; secure; SameSite=Lax`
    and `Cache-Control: max-age=0, must-revalidate, no-cache, no-store`. A second call gives another value.
  - With `-H 'Cookie: _sbp=mine'` the answer is the same 204 without `Set-Cookie: _sbp`; a GET is a 404.
  - It opens no session: `curl -si -X POST $S/stape_keeper/id/create | grep -ci '^set-cookie: PHPSESSID'` → `0`,
    also with `-H 'Cookie: PHPSESSID=abcdefgh12345678'`. A session it opened would be written back over an add
    to cart that ran at the same time.
  - It keeps the page variant of a visitor with a session and another currency. Allow USD, which has a rate
    in every new Magento store, and take the setting back at the end:

    ```sh
    J=$DIR/cookies.txt
    $V/verify-env magento config:set currency/options/allow EUR,USD
    $V/verify-env magento cache:flush
    curl -s -o /dev/null -c $J "$S/customer/section/load/?sections=cart"
    curl -s -o /dev/null -b $J -b form_key=abcdefgh12345678 -c $J -d 'currency=USD&form_key=abcdefgh12345678' $S/directory/currency/switch/
    grep X-Magento-Vary $J
    curl -s -o /dev/null -b $J -c $J -X POST $S/stape_keeper/id/create
    grep X-Magento-Vary $J
    curl -s -b $J $S/joust-duffle-bag.html | grep -om1 '<span class="price">[^<]*'
    $V/verify-env magento config:set currency/options/allow EUR
    $V/verify-env magento cache:flush
    ```

    Both `grep`s print the same 64 hex value and the price stays in dollars (`$48.11`; `€34.00` in EUR).
- **Consent on the page.** Keep the settings of **Wait for marketing consent**, and give the store a host
  whose cookies a browser keeps: `$V/verify-env magento config:set web/unsecure/base_url http://shop.example.localhost:<port>/`,
  the same for `web/secure/base_url`, then `$V/verify-env magento cache:flush`. Chromium resolves
  `*.localhost` by itself. Then, for each visitor,
  `node $V/consent.mjs / <options> --out "$DIR/<visitor>"`:

  | Visitor | Options | `_sbp` at the end | Endpoint requests |
  | --- | --- | --- | --- |
  | grants | `--default denied --update granted` | `<64 hex> (.example.localhost)` | `POST 204` |
  | grants again | `--default denied --update granted --sbp mine` | `mine (.example.localhost)` | `none` |
  | refuses | `--default denied --update denied --sbp mine` | `none` | `none` |
  | returns, has not chosen on this page | `--default denied --sbp mine` | `mine (.example.localhost)` | `none` |
  | returns, granted by default | `--default granted` | `<64 hex> (.example.localhost)` | `POST 204` |
  | no signal, GTM runs | `--gtm runs` | `<64 hex> (.example.localhost)` | `POST 204 <s> s after gtm.load` |
  | no signal, GTM blocked | no options | `none` | `none` |
  | no signal, then denied by default on the page | `--gtm runs --late page` | `none` | `POST 204 <s> s after gtm.load` |
  | no signal, then denied by default on the next page | `--gtm runs --late next` | `none` | `POST 204 <s> s after gtm.load` |
  | no signal, grants, then denied by default on the next page | `--gtm runs --update granted --late next` | `<64 hex> (.example.localhost)` | `POST 204 <s> s after gtm.load` |
  | accepts in a TCF banner | `--gtm runs --tcf open --update granted` | `<64 hex> (.example.localhost)` | `POST 204 <s> s after gtm.load` |
  | refuses in a TCF banner | `--gtm runs --tcf open --update denied --sbp mine` | `none` | `none` |
  | denied by default, accepts in a TCF banner | `--gtm runs --default denied --tcf open --update granted` | `none` | `none` |
  | TCF banner never reports | `--gtm runs --tcf silent` | `none` | `none` |

  Each run prints the page (`200, consent reader printed`), then `_sbp` and the endpoint requests: once after the
  page has loaded and again after what `--update` or `--late` adds. `consent.txt` keeps the lines. After a denying
  default or an open TCF banner the first line has the `_sbp` the visitor came with and no request; without
  a signal, once GTM runs, it has a new `<64 hex>`, which a later denying default deletes unless the visitor granted.
  `<s>` is about 2 without a signal, and the moment of the choice in a TCF banner. Doctor's storefront line fails
  while the store has this host.

  Magento's own Cookie Restriction Mode is not a consent signal: after
  `$V/verify-env magento config:set web/cookie/cookie_restriction 1` and `$V/verify-env magento cache:flush`, 
  `node $V/consent.mjs / --gtm runs --out "$DIR/cookie-restriction"` still prints a new `<64 hex>` and the `POST 204`,
  and `grep 'We use cookies' "$DIR/cookie-restriction/consent.aria.yml"` finds Magento's notice. Set it back to 0
  the same way.

  Restore the host: both base URLs back to `http://localhost:<port>/`. Restore the settings in two saves: first
  **Wait for marketing consent** to No, then **Cookie Keeper** to No and Custom Loader to empty. In one save the
  first field is hidden by the second, so its No is not sent and the stored value stays 1. After the last save,
  `$V/verify-env magento cache:flush`.
- **Module off.** Set **Active** to No on the settings page and capture `/`: no `gtm.js` request,
  no `Stape_Gtm/js/datalayer` in the page.
- **Proof** is `scripts.json` (the loader URL requested) plus the `Set-Cookie: _sbp` header for Cookie
  Keeper, `consent.txt` for **Wait for marketing consent** and the screenshot of the saved settings page.

## Gotchas

- The capture answers only googletagmanager.com with an empty script. A custom domain or Custom
  Loader URL is not stubbed: the request appears in `scripts.json` and fails (no such host), which is
  the expected result here.
- The `--gtm runs` stand-in has no Google consent state (`google_tag_data.ics`), so the part of the consent reader that
  reads it never runs here.
- Custom Loader and Cookie Keeper are hidden while the same-origin proxy is on; they also stay
  inactive while it is fully configured.
- Saving the General group asks Stape's API (`api.app.stape.io`) to generate the loader snippet for
  the configured identifier and stores it (`stape_gtm/general/gtm_snippet`); without a reachable
  Stape API or with a made-up identifier the stored snippet is empty and the default loader renders.
  A real Custom Loader journey needs a real Stape container identifier.
- On `localhost` the `_sbp` domain is `.`, so browsers drop the cookie and `cookies.json` never holds
  it. Read it from the response headers, or give the store a real-looking base URL (**Consent on the page**).
- With **Wait for marketing consent** on No, every response sets `_sbp`, the endpoint's 204 included.
- Full page cache is on. A settings save only marks Page Cache as invalidated (System > Cache Management) and
  the old pages are served until it is refreshed; after a save or a `config:set`, run
  `verify-env magento cache:flush`.
