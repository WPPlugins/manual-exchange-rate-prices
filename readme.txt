=== Manual Exchange Rate Prices ===
Contributors: justice6
Tags: woocommerce, currency, exchange rate, price converter, hide prices
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Requires Plugins: woocommerce
WC requires at least: 7.0
WC tested up to: 11.3
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Enter prices in USD or any currency and show them in your store currency at a rate you set. Hide prices while you update the rate.

== Description ==

**Manual Exchange Rate Prices** multiplies your WooCommerce product prices by an exchange rate that you set yourself. A $100 product shows as EGP 5,000 at a rate of 50, and EGP 5,100 the moment you change the rate to 51. Every product, variation and sale price updates at once, in the shop, cart, checkout and orders.

It is made for stores that price in a stable foreign currency (dollars, euros, yuan…) but sell in a local currency where the rate changes often, and where you, not a bank feed, decide the rate.

= Features =

* **You control the rate.** Type the exchange rate by hand. The price you enter on each product is its price in your base currency; customers see it multiplied by your rate.
* **Hide prices while you update.** One click (also from the admin bar) replaces prices with your message and blocks add-to-cart and checkout, so nobody sees or pays a stale price.
* **Rounding.** Round up, down or to the nearest step (5, 10, 100…).
* **Display control.** Override the currency symbol or code, symbol position, decimals and separators.
* **Safe by design.** Converted prices are never written to your database; your original prices stay untouched. If the rate is missing or invalid, products are hidden instead of being sold at a wrong price.
* **Order protection.** Every order stores the rate used; changing the rate never alters past orders.
* **Cart notice.** Tells customers when prices changed while items were in their cart (classic and block cart/checkout).
* **Price calculator** and an **activity log** of rate changes.
* **Shortcodes.** `[merp_rate]` and `[merp_convert amount="100"]`.
* **Compatible** with High-Performance Order Storage and the Cart/Checkout Blocks. Arabic digits are accepted in the rate field, and the admin is RTL-friendly.
* **No external services.** The plugin makes no outside connections.

= Need more? Get the Pro version =

This plugin uses one base currency. A **separate plugin**, Manual Exchange Rate Prices Pro, is sold on the author's Gumroad page (it is not part of this plugin) and adds:

* Unlimited currencies, each with its own rate (USD + EUR + CNY…)
* A currency per product, per category, or in bulk
* Scheduled rate changes (switch at an exact time)
* A WhatsApp / call / quote button while prices are hidden; hide on a schedule or only for one currency
* Automatic market rates with a safety limit
* Price endings (x.99), original-price display, CSV export, settings import/export and WP-CLI

[Get the Pro version](https://justice6.gumroad.com/l/manual-exchange-rate-pro).

= How it works =

Keep entering product prices in your base currency (for example USD). On the storefront, the plugin multiplies each price by your rate. Your stored prices never change, so you can turn the plugin off at any time and your products return to their original prices.

= What is not converted =

Fixed-amount coupons, shipping rates and minimum-spend values are entered in your store currency, so they are not converted.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/` or install it from the Plugins screen.
2. Activate **Manual Exchange Rate Prices** (WooCommerce must be active).
3. Go to **WooCommerce → Exchange Rates**, enter your rate (for example USD = 50), tick **Enable price conversion** and save.
4. Keep entering product prices in your base currency. Customers see the converted price.

== Frequently Asked Questions ==

= Why does it say "Conversion is OFF"? =
The plugin is switched off after installation so your prices cannot change before you set a rate. Set your store currency in WooCommerce → Settings → General, then open WooCommerce → Exchange Rates, type your rate, tick "Enable price conversion" and save. A Quick Start checklist on that screen shows what is still missing.

= Do I need to change my product prices? =
No. Keep entering prices in your base currency. The plugin converts them on the storefront. Your stored prices are never modified.

= Which currency do customers pay in? =
Your WooCommerce store currency (WooCommerce → Settings → General). Set it to EGP (or any currency) and the plugin converts from your base currency into it.

= How do I change the rate without customers seeing a wrong price? =
Click **Hide prices now** (admin bar or settings screen), save the new rate, then **Show prices now**.

= Can I use more than one base currency? =
The free plugin uses one base currency for all products. The separate Pro version supports unlimited currencies, with a currency per product or category.

= Does it work with variable products and sale prices? =
Yes. Sale prices and variations are converted consistently.

= Does it affect the WooCommerce REST API? =
Management endpoints (`/wc/v3`) keep returning your raw stored prices so apps and imports are not corrupted. The Store API used by the block cart and checkout returns converted prices.

= Will it conflict with my caching plugin? =
The plugin clears WooCommerce price caches and popular cache plugins whenever you save. If you use server-level or CDN caching, purge it after changing the rate.

= What happens to existing orders when I change the rate? =
Nothing. Orders keep the amounts they were created with and store the rate used.

= Is support included? =
The plugin is provided as is. You are welcome to ask a question or share an idea at justice6labs@gmail.com or in the plugin's WordPress.org forum, but replies and updates are not guaranteed.

= Does it delete my data on uninstall? =
Only if you tick "Delete all plugin data" in *Tools & Help*.

== Screenshots ==

1. Rates screen: your rate, a plain explanation.
2. Products dashboard Showing both Prices theire orginal USD Prices and the converted EGP Prices.
3. Products Page Showing Prices after conversion In EGP.
4. Prices are hidden for updating.
5. Hide-prices mode on a product page.
6. A live price calculator.

== Changelog ==

= 1.0.1 =
* Added a Quick Start checklist and clearer status messages that explain how to turn conversion on.

= 1.0.0 =
* Initial release.
