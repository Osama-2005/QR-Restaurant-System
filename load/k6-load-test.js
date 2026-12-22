/*
 * k6-load-test.js
 * Load test (AB#28) for the customer pages: US-01 View Menu and US-02 Place Order (cart only).
 * Each virtual user (VU) acts like a customer: scans a table QR code, reads the menu,
 * adds an item to the cart and reviews the cart.
 *
 * IMPORTANT: this test NEVER submits an order (it does not call place-order.php).
 * It runs against production, where fake orders would fill the database and would
 * change the waiting time estimates shown to real customers (US-06).
 *
 * How to run it: see docs/load-test.md
 */
import http from 'k6/http';
import { check, sleep } from 'k6';

// The site to test, given with -e BASE_URL=... (no slash at the end)
const BASE_URL = __ENV.BASE_URL || 'http://localhost:8080';

// The demo data in database/schema.sql: 5 table tokens
const TABLE_TOKENS = [
    'table-1-a7f3',
    'table-2-b9k2',
    'table-3-c4m8',
    'table-4-d1q5',
    'table-5-e6r9',
];

// Available menu items. 8 (Mansaf) is left out because it is not available.
const ITEM_IDS = [1, 2, 3, 4, 5, 6, 7, 9, 10];

export const options = {
    // How many virtual users are active over time
    stages: [
        { duration: '30s', target: 10 }, // warm up: 0 to 10 users
        { duration: '2m', target: 20 },  // main load: grow to 20 users
        { duration: '30s', target: 0 },  // cool down: back to 0
    ],
    // The test fails if one of these limits is broken
    thresholds: {
        http_req_failed: ['rate<0.01'],    // less than 1% of requests fail
        http_req_duration: ['p(95)<1500'], // 95% of requests take less than 1.5 seconds
    },
};

// Returns one random element of a list
function pickRandom(list) {
    return list[Math.floor(Math.random() * list.length)];
}

// A real customer needs some time to read before the next click (1 to 3 seconds)
function think() {
    sleep(1 + Math.random() * 2);
}

// Records in the summary whether the page answered with status 200
function checkStatus(response) {
    check(response, { 'status is 200': (r) => r.status === 200 });
}

// One iteration = one customer visit.
// k6 gives each VU its own cookies, so the PHP session (table and cart) works like
// in a browser. The cookies are cleared after each iteration: every visit is a new customer.
export default function () {
    // Step 1: scan the QR code on a table (PHP saves the table and redirects to the menu)
    checkStatus(http.get(`${BASE_URL}/index.php?table=${pickRandom(TABLE_TOKENS)}`));
    think();

    // Step 2: read the menu
    checkStatus(http.get(`${BASE_URL}/index.php`));
    think();

    // Step 3: add one item to the cart (PHP redirects back to the menu)
    checkStatus(http.post(`${BASE_URL}/cart.php`, {
        action: 'add',
        item_id: String(pickRandom(ITEM_IDS)),
        quantity: '1',
    }));
    think();

    // Step 4: review the cart
    const cartPage = http.get(`${BASE_URL}/cart.php`);
    checkStatus(cartPage);
    // Status 200 alone would not notice a lost session (PHP redirects to the menu,
    // which is also 200). The "Submit order" button only appears if the cart has an item.
    check(cartPage, { 'cart has the item': (r) => String(r.body).includes('Submit order') });
    think();

    // Step 5: health check (PHP and the database answer)
    checkStatus(http.get(`${BASE_URL}/health.php`));
    think();

    // No step 6: the order is never submitted (see the comment at the top)
}
