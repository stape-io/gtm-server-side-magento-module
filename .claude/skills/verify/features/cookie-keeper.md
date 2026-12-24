# Cookie Keeper: waiting for marketing consent

With **Cookie Keeper** and **Wait for marketing consent** on, no storefront response sets `_sbp`. The page carries
the consent reader, a script before the GTM loader, which sets the cookie through an endpoint of the module after
the visitor grants marketing consent and deletes it on a refusal. Cookie Keeper without the wait is in
[GTM loader](./gtm-loader.md).

## Sub-features

- `consent-endpoint` `POST /stape_keeper/id/create` sets `_sbp` when the visitor has none.
- `consent-reader` sends this POST once `ad_storage` is granted, or when Google Tag Manager runs and the page gives
  no consent signal at all, and deletes `_sbp` on a refusal. On a page without Google Consent Mode an IAB TCF
  banner's Purpose 1 stands in for `ad_storage`.

## How to get to it (user POV)

- Merchant: Stores > Configuration > Stape > Stape Conversion Tracking > General: **Cookie Keeper**, then
  **Wait for marketing consent**; Save Config.
- Shopper: open any storefront page and choose in the consent banner.

## Driving it with consent.mjs

Preconditions:

- Baseline store, doctor all `ok`.
- On the settings page fill `Custom Loader` with `abcdefgh`, press Tab, set **Cookie Keeper** and **Wait for
  marketing consent** to Yes, save, then `$V/verify-env magento cache:flush`.
- `S=http://localhost:<port>` and `DIR=$($V/verify-env evidence cookie-keeper-consent)`.

Recipes:

- **Endpoint.**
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
  - It answers before core's plugins:
    `curl -si -X POST $S/stape_keeper/id/create | grep -ciE '^set-cookie: (private_content_version|form_key)='` → `0`.
    Without `sortOrder="-1"` in `etc/frontend/di.xml` it is `1`, and Hyvä reloads the customer's sections after a grant.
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
- **Consent on the page.** Give the store a host whose cookies a browser keeps:
  `$V/verify-env magento config:set web/unsecure/base_url http://shop.example.localhost:<port>/`,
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
- **Restore.** Both base URLs back to `http://localhost:<port>/`. Restore the settings in two saves: first
  **Wait for marketing consent** to No, then **Cookie Keeper** to No and Custom Loader to empty. In one save the
  first field is hidden by the second, so its No is not sent and the stored value stays 1. After the last save,
  `$V/verify-env magento cache:flush`.
- **Proof** is the response headers of the endpoint, `consent.txt` of each visitor and the screenshot of the saved
  settings page.

## Gotchas

- The `--gtm runs` stand-in has no Google consent state (`google_tag_data.ics`), so the part of the consent reader that
  reads it never runs here.
- With **Wait for marketing consent** on No, every response sets `_sbp`, the endpoint's 204 included.
- Full page cache is on: after a save or a `config:set`, run `verify-env magento cache:flush`.
