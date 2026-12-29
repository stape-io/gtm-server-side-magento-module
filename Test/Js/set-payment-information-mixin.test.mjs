import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const source = readFileSync(
    new URL('../../view/frontend/web/js/action/set-payment-information-mixin.js', import.meta.url),
    'utf8'
);

const address = {
    firstname: 'Jane',
    lastname: 'Doe',
    email: 'jane@example.test',
    telephone: '5550100',
    countryId: 'US',
    region: 'California',
    city: 'Los Angeles',
    street: ['1 Main St', 'Apt 2'],
    postcode: '90001',
};

const quote = {
    billingAddress: () => address,
    shippingAddress: () => address,
    isVirtual: () => false,
    totals: () => ({ items_qty: 2, base_grand_total: 78 }),
    getItems: () => [{ item_id: '7', product_id: '1', name: 'Joust Duffle Bag', sku: '24-MB01', qty: 2 }],
};

const sections = {
    customer: {},
    cart: {
        stape_cart_id: 'cart-1',
        stape_cart_value: 78,
        stape_currency: 'EUR',
        items: [{
            item_id: '7',
            product_id: '1',
            product_sku: '24-MB01',
            category: 'Bags',
            stape_price: 34,
            stape_line_total: 68,
        }],
    },
};

const modules = {
    'mage/utils/wrapper': { wrap: (target, wrapper) => (...args) => wrapper(target, ...args) },
    underscore: { find: (list, predicate) => list.find(predicate) },
    'Magento_Checkout/js/model/quote': quote,
    'Magento_Customer/js/customer-data': { get: (name) => () => sections[name] },
};

const eventsOn = { stapeEventSuffix: '_stape', userDataEnabled: true, useDisplayCurrency: false };

function submitPayment(window, console = globalThis.console) {
    let mixin;
    const define = (names, factory) => {
        mixin = factory(...names.map((name) => modules[name]));
    };
    new Function('define', 'window', 'console', source)(define, window, console);

    return mixin(() => Promise.resolve('saved'))({}, { method: 'paypal_express' }, false);
}

test('does nothing when the page has no data layer and ecommerce events are off', async () => {
    const window = {};

    assert.equal(await submitPayment(window), 'saved');
    assert.deepEqual(window, {});
});

test('pushes nothing to a data layer it does not own when ecommerce events are off', async () => {
    const window = { dataLayer: [] };

    assert.equal(await submitPayment(window), 'saved');
    assert.deepEqual(window.dataLayer, []);
});

test('leaves the shopper out of payment_info when user data is off', async () => {
    const window = { dataLayer: [], dataLayerConfig: { ...eventsOn, userDataEnabled: false } };

    await submitPayment(window);

    const event = window.dataLayer[1];
    assert.equal(event.event, 'payment_info_stape');
    assert.equal(event.ecommerce.value, '78.00');
    assert.ok(!('user_data' in event));
});

test('pushes the whole payment_info event when ecommerce events and user data are on', async () => {
    const window = { dataLayer: [], dataLayerConfig: eventsOn };

    assert.equal(await submitPayment(window), 'saved');
    assert.deepEqual(JSON.parse(JSON.stringify(window.dataLayer)), [
        { ecommerce: null },
        {
            event: 'payment_info_stape',
            ecomm_pagetype: 'basket',
            user_data: {
                first_name: 'Jane',
                last_name: 'Doe',
                email: 'jane@example.test',
                phone: '5550100',
                country: 'US',
                region: 'California',
                city: 'Los Angeles',
                street: '1 Main St, Apt 2',
                zip: '90001',
            },
            ecommerce: {
                cart_state: {
                    cart_id: 'cart-1',
                    cart_quantity: 2,
                    currency: 'EUR',
                    cart_value: '78.00',
                    lines: [{
                        item_variant: null,
                        item_id: '1',
                        item_name: 'Joust Duffle Bag',
                        item_sku: '24-MB01',
                        quantity: 2,
                        line_total_price: '68.00',
                        price: '34.00',
                    }],
                },
                currency: 'EUR',
                cart_total: '78.00',
                cart_quantity: 2,
                value: '78.00',
                items: [{
                    item_name: 'Joust Duffle Bag',
                    item_id: '1',
                    item_sku: '24-MB01',
                    item_category: 'Bags',
                    price: '34.00',
                    quantity: 2,
                    item_variant: null,
                }],
            },
        },
    ]);
});

test('uses the plain event name when the suffix is off', async () => {
    const window = { dataLayer: [], dataLayerConfig: { ...eventsOn, stapeEventSuffix: '' } };

    await submitPayment(window);

    assert.equal(window.dataLayer[1].event, 'payment_info');
});

test('logs an error in the event and lets the payment go on', async () => {
    const window = {
        dataLayer: { push() { throw new Error('broken tag'); } },
        dataLayerConfig: eventsOn,
    };
    const logged = [];

    assert.equal(await submitPayment(window, { error: (...args) => logged.push(args) }), 'saved');
    assert.equal(logged[0][1].message, 'broken tag');
});
