=== Vericeive for WooCommerce ===
Contributors: stuff0577
Tags: crypto, woocommerce, payments, vericeive, bitcoin
Requires at least: 5.8
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Accept crypto payments (BTC, BCH, LTC, DOGE, Dash) in WooCommerce through Vericeive.

== Description ==
Vericeive is a multi-currency crypto payment gateway. This plugin integrates Vericeive with WooCommerce for smooth checkout and order processing.

== Installation ==
1. Upload the `vericeive-for-woocommerce` folder to `/wp-content/plugins/`.
2. Activate the plugin through the 'Plugins' menu.
3. Go to WooCommerce → Settings → Payments → Vericeive to configure your API keys.

== Changelog ==
= 1.0.1 =
* Security: refuse payment webhooks when no webhook secret is saved.
* Create a webhook secret when settings are saved with the field blank.
* Hide the payment method at checkout until a webhook secret exists.

= 1.0 =
* Initial release.
