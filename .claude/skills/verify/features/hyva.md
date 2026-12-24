# Hyvä theme

On a Hyvä storefront the module renders its own templates (`view/frontend/templates/hyva`) and its own data
layer script (`view/frontend/web/js/hyva/Datalayer.js`) instead of the Luma ones. The store image has Luma only.
Hyvä is public on GitHub since its open-source release (OSL-3.0 / AFL-3.0) and needs no licence key.

## Installing it

Into a store that `verify-env up` started, doctor all `ok`. It takes about 2 minutes and goes away with
`verify-env down`. `<project>` is `project` in `.verify/env.json`.

```sh
docker exec -i -w /data <project>-magento bash -se <<'SH'
for name in default-theme default-theme-csp theme-module base-layout-reset email-module \
    order-cancellation-webapi mollie-theme-bundle compat-module-fallback; do
  composer config "repositories.hyva-$name" \
    "{\"type\":\"vcs\",\"url\":\"https://github.com/hyva-themes/magento2-$name.git\",\"no-api\":true}"
done
COMPOSER_MEMORY_LIMIT=-1 composer require --no-interaction --no-audit \
  hyva-themes/magento2-default-theme hyva-themes/magento2-default-theme-csp
php bin/magento setup:upgrade
SH
```

This installs those eight `hyva-themes` packages (theme 1.5.7) and, from Packagist, the ones
`mollie-theme-bundle` requires: `mollie/magento2`, `mollie/magento2-hyva-compatibility` and
`mollie/mollie-api-php`.

Switch the store to it with the ID of `Hyva/default`, or `Hyva/default-csp` for strict CSP:

```sh
$V/verify-env sql "select theme_id, theme_path from theme where area = 'frontend'"
$V/verify-env magento config:set design/theme/theme_id <id>
$V/verify-env magento cache:flush
```

Restore Luma the same way, with the ID of `Magento/luma`.

## Driving it with drive.mjs

- The recipes of [GTM loader](./gtm-loader.md) and [Cookie Keeper](./cookie-keeper.md) run unchanged.
- The page is Hyvä when it loads `css/styles.css` of `Hyva/default` or `Hyva/default-csp`, and no RequireJS.
- Data layer: the category, product and cart pages set `window.stapeDataLayer`; the home page does not.

## Gotchas

- Hyvä ships no checkout: `/checkout/` renders without one. Drive the checkout on Luma.
- The Luma handles of [Storefront tracking events](./storefront-tracking.md), and `addToCart` of `drive.mjs`,
  are not checked on Hyvä.
