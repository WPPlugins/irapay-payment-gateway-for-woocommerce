=== Irapay Payment Gateway for WooCommerce ===
Contributors: irapay
Tags: woocommerce, payment gateway, qris, virtual account, indonesia
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Accept QRIS and Indonesian Virtual Account payments in WooCommerce via Irapay (PT Inkrova Creative Industries).

== Description ==

Official WooCommerce payment gateway plugin for **Irapay** (operated by **PT Inkrova Creative Industries**, registered PSE Lingkup Privat Komdigi No. `022863.01/DJAI.PSE/12/2026`).

Connect your WooCommerce store to Irapay API v2 hosted checkout in minutes:

* **Indonesian Payment Channels:** Accept instant **QRIS** (GoPay, OVO, DANA, ShopeePay, LinkAja, and all Indonesian Mobile Banking apps) and **Virtual Accounts** (BRI, BNI, CIMB Niaga, Permata, Maybank, BNC, Artha Graha, Sampoerna, and more).
* **Hosted Checkout (Zero Bloat):** Customers complete payment on Irapay's fast hosted checkout page — no heavy front-end libraries or card data ever touch your WordPress database.
* **Sandbox & Live Modes:** Test end-to-end checkout and webhooks safely in Sandbox mode before going Live.
* **Multi-Layer Webhook Security:** Validates `X-Irapay-Signature` (`HMAC-SHA256` with timestamp) or `X-Secret`, followed by a server-to-server status verification against `GET /api/v2/transaction-status/{slug}/{txn_id}` matching both `order_id` and `amount`.
* **Modern WooCommerce Ready:** Compatible with **High-Performance Order Storage (HPOS)** and both **Classic Checkout** and **WooCommerce Checkout Blocks**.

== External services ==

This plugin connects to the **Irapay Payment API** (`https://app.irapay.id`, or a custom Base URL configured by the store administrator) to create hosted payment links and verify transaction statuses.

* **When data is sent:**
  1. When a customer places an order using Irapay at checkout (`POST /api/v2/create-payment-link`).
  2. When Irapay delivers a payment completion webhook and the plugin re-checks the payment status (`GET /api/v2/transaction-status/{slug}/{txn_id}`).
* **What data is sent:** Your configured Project Slug, API Key (in request headers), WooCommerce Order ID, order total amount (IDR), QRIS-only preference, and order return URL. No customer payment card numbers (PAN/CVV) are collected or stored by this plugin.
* **Service provider:** PT Inkrova Creative Industries (`https://irapay.id`)
* **Terms of Service:** https://irapay.id/p/terms
* **Privacy Policy:** https://irapay.id/p/privacy

== Installation ==

1. Install and activate **WooCommerce**.
2. Upload the `woocommerce-irapay` folder to `/wp-content/plugins/` or upload `irapay-woocommerce.zip` via **Plugins > Add New > Upload Plugin**.
3. Activate **Irapay Payment Gateway for WooCommerce**.
4. Go to **WooCommerce > Settings > Payments > Irapay**.
5. Enter your **Project Slug**, **Project API Key (`X-Api-Key`)**, and **Webhook Secret** from your [Irapay Merchant Dashboard](https://app.irapay.id/dashboard).
6. Copy the **Webhook URL** shown on the settings page (e.g. `https://yourstore.com/?wc-api=irapay_wc_gateway`) and paste it into your project settings on the Irapay Dashboard.

== Frequently Asked Questions ==

= Do I need an Irapay account? =
Yes. You can register for free at https://app.irapay.id/register and immediately test payments in Sandbox mode without waiting.

= Does this plugin support WooCommerce HPOS and Checkout Blocks? =
Yes. Both High-Performance Order Storage (Custom Order Tables) and WooCommerce Checkout Blocks are supported out of the box.

= What happens when Irapay adds new bank channels or updates payment providers? =
All payment channels are managed dynamically on Irapay's hosted checkout page, so your WooCommerce store automatically receives new channels without needing a plugin update.

== Changelog ==

= 1.0.0 =
* Initial release supporting Irapay API v2 Payment Links (QRIS & Virtual Accounts).
* Added HMAC-SHA256 webhook signature verification and server-to-server transaction status re-check.
* Added WooCommerce HPOS and Checkout Blocks compatibility.
