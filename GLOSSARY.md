# Stape GTM Server Side for Magento 2

A Magento 2 module that puts a merchant's store on server-side tagging: it loads Google Tag Manager, pushes ecommerce events to the data layer and sends order webhooks to the merchant's server GTM container.

## Language

### Containers and identifiers

**Web GTM ID**:
The ID of the merchant's web Google Tag Manager container, in the form `GTM-XXXXXX`.
_Avoid_: container ID, GTM container ID

**Server container URL**:
The URL of the merchant's server GTM container, from which the store loads the GTM script and to which it sends webhooks.
_Avoid_: custom domain, GTM container URL, sGTM URL

**Stape container identifier**:
The short identifier Stape assigns to a server container hosted on Stape, used to address that container's Custom Loader.
_Avoid_: custom loader, container ID

**Stape container API key**:
The secret key of a Stape-hosted server container, used for the Same-origin proxy.
_Avoid_: container identifier, API token

### Stape power-ups

**Custom Loader**:
The Stape power-up that serves the web GTM script from the merchant's server container instead of googletagmanager.com.
_Avoid_: custom GTM loader, loader (for the identifier)

**Cookie Keeper**:
The Stape power-up that restores a visitor's tracking cookies when the browser cuts their lifetime short, using the ID the store keeps in the first-party `_sbp` cookie.
_Avoid_: keep cookie

**Consent reader**:
The script the storefront page carries while Wait for marketing consent is on: it asks the store for `_sbp` once the visitor grants marketing consent, or when Google Tag Manager runs and the page gives no consent signal at all, and deletes `_sbp` after a refusal.
_Avoid_: consent banner, CMP (for this script)

### Settings

**Wait for marketing consent**:
The setting that stops storefront responses from setting `_sbp`; the page asks for the cookie once the visitor grants marketing consent, or when Google Tag Manager runs and the page gives no consent signal at all.
_Avoid_: Consent Mode setting, Cookie Restriction Mode
