# Qpay Gateway for WooCommerce

Redirect WooCommerce checkout to the Qatar Qpay hosted payment page and update the order when the customer returns.

The plugin posts the order to `https://qpayi.com:9100/api/gateway/v1.0` (or the demo host while sandbox mode is on). Qpay sends the customer back to `/?wc-api=WC_Gateway_Qpay`.

## Requirements

- WordPress with WooCommerce active
- PHP 7.0 or newer (PHP 8.1 or newer is recommended)
- Store currency set to QAR
- A Qpay gateway ID and secret key
- HTTPS on the store
- The classic checkout. Payment is submitted from the order-pay receipt page, not from the Checkout block

## Installation

1. Copy this directory to `wp-content/plugins/qpay-gateway-devomman`.
2. In WordPress, open **Plugins** and activate **Qpay Gateway by Devomman**.
3. Open **WooCommerce → Settings → Payments → Qpay**.

WooCommerce must be installed and active. The gateway does nothing until `WC_Payment_Gateway` exists.

## Configuration

| Setting | What to enter |
| --- | --- |
| Enable/Disable | Turn the method on at checkout. |
| Title | Label shown to the customer. Defaults to "Qpay". |
| Description | Text under the title at checkout. |
| Qpay Sandbox | Checked by default. Payments go to `https://demomerchant.qpayi.com:9100/api/gateway/v1.0`. Uncheck it only after a demo payment succeeds. Live payments go to `https://qpayi.com:9100/api/gateway/v1.0`. |
| Gateway ID | Merchant gateway ID from Qpay. |
| Secret Key | Merchant secret from Qpay. |

Set the WooCommerce currency to **QAR** before taking payments. The gateway is built for Qatari riyal.

Sandbox mode changes the host only. The form still sends `mode=LIVE`. Confirm in the Qpay demo portal that the demo host accepts that value before you rely on sandbox.

The return URL must be reachable by the customer's browser:

`https://example.com/?wc-api=WC_Gateway_Qpay`

Security plugins that block unknown query arguments will stop Qpay from returning to the store.

## Security

- Serve the site over HTTPS. The hosted payment form includes the Qpay secret key because that is what this gateway posts to Qpay. Treat the key as a merchant credential, limit who can open wp-admin, and rotate the key in the Qpay portal if the site is compromised.
- Do not commit live gateway credentials, and do not paste them into tickets or chat.
- The order is updated from the browser return after the plugin compares the returned reference with the WooCommerce order key. Before you ship, match the order in WooCommerce with the capture in the Qpay merchant dashboard.
- Do not expose payment logs on the web. If `logs/qpay.log` exists inside this plugin, it can contain customer and payment data. Delete it and block public access to that directory. Prefer **WooCommerce → Status → Logs** when you need diagnostics.
- An SSL certificate does not replace the checks above. It protects the connection while the customer is on your site.

## Development

GitHub Actions runs `php -l` on PHP 7.4, 8.1, 8.2, 8.3, and 8.4 for every push and pull request.

Release history through 1.2.9 is in [changelog.txt](changelog.txt). The WordPress plugin header is in [readme.txt](readme.txt).
