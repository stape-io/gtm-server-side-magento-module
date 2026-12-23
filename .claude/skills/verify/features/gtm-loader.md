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
- `cookie-keeper` the `_sbp` cookie set on storefront responses while Cookie Keeper is on; removed when it is turned off.
- `cookie-keeper-consent` with **Wait for marketing consent** on, no storefront response sets `_sbp`;
  `POST /stape_keeper/id/create` sets it when the visitor has none. The page carries the consent reader,
  a script before the loader that sends this POST once `ad_storage` is granted and deletes `_sbp` on a refusal.
- `loader-off` no snippet and no dataLayer bootstrap while the module is inactive or the ID is empty.

## How to get to it (user POV)

- Merchant: Stores > Configuration > Stape > Stape Conversion Tracking > General: **Active**,
  **Web Google Tag Manager ID**, **Custom Domain**, **Custom Loader**, **Cookie Keeper**; Save Config.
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
  `S=http://localhost:<port>`:
  - Page and AJAX responses set nothing: `curl -s -o /dev/null -D - "$S/" | grep -ci '^set-cookie: _sbp'`
    → `0`, the same for `/customer/section/load/?sections=cart` and a 404 page, and with
    `-H 'Cookie: _sbp=mine'`.
  - The endpoint sets it: `curl -si -X POST $S/stape_keeper/id/create | grep -iE '^(HTTP|cache-control|set-cookie: _sbp)'`
    → `HTTP/1.1 204 No Content`,
    `Set-Cookie: _sbp=<64 hex>; expires=<date>; Max-Age=63072000; path=/; domain=.; secure; SameSite=Lax`
    and `Cache-Control: max-age=0, must-revalidate, no-cache, no-store`. A second call gives another value.
  - With `-H 'Cookie: _sbp=mine'` the answer is the same 204 without `Set-Cookie: _sbp`; a GET is a 404.
  - It opens no session: `curl -si -X POST $S/stape_keeper/id/create | grep -ci '^set-cookie: PHPSESSID'` → `0`.
  - It keeps the page variant of a visitor with a session and another currency. Allow USD
    (`$V/verify-env magento config:set currency/options/allow EUR,USD`,
    `$V/verify-env sql "insert into directory_currency_rate values ('EUR','USD',2) on duplicate key update rate=2"`,
    `$V/verify-env magento cache:flush`), then with `J=$DIR/cookies.txt`:

    ```sh
    curl -s -o /dev/null -c $J "$S/customer/section/load/?sections=cart"
    curl -s -o /dev/null -b $J -b form_key=abcdefgh12345678 -c $J -d 'currency=USD&form_key=abcdefgh12345678' $S/directory/currency/switch/
    grep X-Magento-Vary $J
    curl -s -o /dev/null -b $J -c $J -X POST $S/stape_keeper/id/create
    grep X-Magento-Vary $J
    curl -s -b $J $S/joust-duffle-bag.html | grep -om1 '<span class="price">[^<]*'
    ```

    Both `grep`s print the same 64 hex value and the price stays `$68.00` (`€34.00` in EUR).
  - **Consent on the page** below drives the same setting in a browser.
  - Restore in two saves: first **Wait for marketing consent** to No, then **Cookie Keeper** to No and
    Custom Loader to empty. In one save the first field is hidden by the second, so its No is not sent
    and the stored value stays 1.
- **Consent on the page.** With both settings on Yes as above, give the store a host whose cookies a
  browser keeps: `$V/verify-env magento config:set web/unsecure/base_url https://shop.example.test/`, the same
  for `web/secure/base_url`, `config:set web/secure/use_in_frontend 1`, `cache:flush`. `consent.mjs` answers
  that host from the store's port, so it needs no DNS or certificate. Every run prints
  `page: 200, consent reader printed` first, then:

  | Visitor | Options | Prints |
  | --- | --- | --- |
  | Grants | `--default denied --update granted` | `default denied: _sbp none, requests to /stape_keeper/id/create: none`, then `update granted: _sbp <64 hex> (domain .example.test), requests to /stape_keeper/id/create: POST 204` |
  | Grants again | `--default denied --update granted --sbp mine` | `_sbp mine (domain .example.test)` and `none` for requests, on both lines |
  | Refuses | `--default denied --update denied --sbp mine` | `default denied: _sbp mine …`, then `update denied: _sbp none, requests to /stape_keeper/id/create: none` |
  | Returns, banner not answered on this page | `--default denied --sbp mine` | `default denied: _sbp mine (domain .example.test), requests to /stape_keeper/id/create: none` |
  | Returns, granted by default | `--default granted` | `default granted: _sbp <64 hex> (domain .example.test), requests to /stape_keeper/id/create: POST 204` |

  e.g. `node $V/consent.mjs / --default denied --update granted --out "$DIR/grant"`. Doctor's storefront line
  fails while the store has this host. Afterwards set both base URLs back to `http://localhost:<port>/`,
  `use_in_frontend` to 0, and flush.
- **Module off.** Set **Active** to No on the settings page and capture `/`: no `gtm.js` request,
  no `Stape_Gtm/js/datalayer` in the page.
- **Proof** is `scripts.json` (the loader URL requested) plus the `Set-Cookie: _sbp` header for Cookie
  Keeper and the screenshot of the saved settings page.

## Gotchas

- The capture answers only googletagmanager.com with an empty script. A custom domain or Custom
  Loader URL is not stubbed: the request appears in `scripts.json` and fails (no such host), which is
  the expected result here.
- Custom Loader and Cookie Keeper are hidden while the same-origin proxy is on; they also stay
  inactive while it is fully configured.
- Saving the General group asks Stape's API (`api.app.stape.io`) to generate the loader snippet for
  the configured identifier and stores it (`stape_gtm/general/gtm_snippet`); without a reachable
  Stape API or with a made-up identifier the stored snippet is empty and the default loader renders.
  A real Custom Loader journey needs a real Stape container identifier.
- On `localhost` the `_sbp` domain is `.`, so browsers drop the cookie and `cookies.json` never holds
  it. Read it from the response headers, or give the store a real-looking base URL (**Consent on the page**).
- A page without any consent signal asks for `_sbp` only once Google Tag Manager runs. Here `gtm.js` is
  answered empty, so `consent.mjs` without `--default` prints `_sbp none`.
- With **Wait for marketing consent** on No, every response sets `_sbp`, the endpoint's 204 included.
- Full page cache is on: after a settings save the admin flushes the affected caches, but a
  `config:set` from the CLI needs `verify-env magento cache:flush`.
