=== WooCommerce Qpay Gateway ===
Contributors: devomman
Donate link: https://www.paypal.com/cgi-bin/webscr?cmd=_s-xclick&hosted_button_id=R4VUVBATFM8FN&source=url
Tags: qa, qatar, qpay, woocommerce, payments
Requires at least: 4.7
Tested up to: 6.7
Stable tag: 1.2.9
Requires PHP: 7.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Accept Qpay card payments on a WooCommerce store by redirecting checkout to Qpay.

== Description ==

A payment gateway for Qatar Qpay. You need a Qpay merchant account, a gateway ID, and a secret key.

The customer chooses Qpay at checkout. WooCommerce opens the order-pay receipt page, which posts the order to Qpay. Qpay sends the customer back to the store, and the gateway updates the order.

Set the store currency to QAR. Sandbox mode is on by default and posts to the Qpay demo host. Uncheck it before accepting live payments.

Use the classic WooCommerce checkout. This gateway submits payment from the receipt page and does not register a Checkout block payment method.

HTTPS is required for a production store. The payment form posts the Qpay secret key to Qpay, so limit wp-admin access and rotate that key if the site is compromised. Confirm each capture in the Qpay merchant dashboard before you ship. Delete `logs/qpay.log` if it exists inside the plugin directory; it can contain payment data and may be reachable on the web.

== Installation ==

1. Upload the plugin directory to `/wp-content/plugins/`, or install the zip through the Plugins screen.
2. Activate **Qpay Gateway by Devomman**. WooCommerce must already be active.
3. Open WooCommerce, then Settings, then Payments, then Qpay.
4. Enter the Gateway ID and Secret Key from your Qpay merchant account.
5. Leave **Qpay Sandbox** checked until a demo payment succeeds, then clear it for live payments.
6. Set the WooCommerce currency to QAR.
7. Confirm the browser can open `/?wc-api=WC_Gateway_Qpay` on your site. That is the URL Qpay returns the customer to.

== Frequently Asked Questions ==

= The gateway does not appear at checkout. =

WooCommerce must be active, the gateway must be enabled, and both the gateway ID and the secret key must be saved. Use the classic checkout. The Checkout block does not load this gateway.

= Are test payments live charges? =

Sandbox is enabled by default. While it is checked, the form is posted to `https://demomerchant.qpayi.com:9100/api/gateway/v1.0`. The posted `mode` field is still `LIVE`. Confirm with Qpay that the demo host accepts that value. Uncheck sandbox only when you intend to charge cards on `https://qpayi.com:9100/api/gateway/v1.0`.

= Does the return URL mark the order paid by itself? =

The gateway updates the order when Qpay returns the customer and the returned reference matches the WooCommerce order key. Reconcile the order with the Qpay merchant dashboard before shipping.

== Changelog ==

= 1.2.9 =
* See changelog.txt.
