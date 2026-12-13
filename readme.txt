=== Afojet Currency Converter – Multi Currency Switcher for WooCommerce ===
Contributors: afojet
Tags: currency converter, currency switcher, multi currency, woocommerce, exchange rates
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Free WooCommerce currency converter and currency switcher. Show prices in each shopper's currency with your own exchange rates.

== Description ==

**Afojet Currency Converter is a free multi currency plugin for WooCommerce.** Shoppers pick their currency from a currency switcher, and your store shows product prices, shipping, coupons and the cart total in that currency, using exchange rates you set yourself.

Sell to customers in other countries without making a separate shop: keep your products priced in your base currency (for example INR) and let shoppers see and pay in US dollars, euros, pounds, dirhams or any other currency WooCommerce supports.

= Currency converter features =

* **Unlimited currencies** next to your store's base currency.
* **Your own exchange rates**: set the rate for each currency, and the number of decimals.
* **Currency switcher** as a dropdown or a list of links: shortcode, widget, a floating switcher in the corner of every page, and a switcher under the price on product pages.
* **Full price conversion**: simple and variable product prices, sale prices, shipping costs, fixed coupons and free-shipping minimums.
* **Price filter in the shopper's currency**: the WooCommerce price filter widget and the product filter blocks follow the selected currency.
* **Checkout currency**: let shoppers pay in the currency they picked, or show converted prices while browsing and take payment in your base currency.
* **Order records**: every order keeps the base currency, the exchange rate used and the total in your base currency. Refunds go back in the order currency.
* **WooCommerce blocks and HPOS**: works with the classic checkout, the Cart and Checkout blocks, and High-Performance Order Storage.
* **Private and fast**: no calls to outside services and no tracking.

= Who is it for? =

* WooCommerce stores that sell abroad and want to show local prices.
* Shops in India, the UAE, the UK, Europe or the US that want a simple currency switcher without a monthly fee.
* Store owners who prefer to control their own exchange rates.

= Payment gateways and currencies =

Not every payment method accepts every currency: your gateway account, country and settlement settings decide that. For example, Razorpay needs International Payments enabled, and Braintree needs a merchant account per currency. If you are unsure, choose "take payment in the base currency" on the Checkout tab. Test a real payment in every currency before going live.

= Currency Converter Pro =

[Currency Converter Pro](https://www.afojet.com/product/afojet-currency-converter-pro) adds automatic exchange rates from ExchangeRate-API, Frankfurter, Open Exchange Rates and CurrencyAPI with a backup provider, payment methods per currency (PayPal, Stripe, Razorpay, Braintree, Worldpay, 2Checkout and more), exchange-rate markup, currency by visitor country, fixed product prices per currency, smart checkout fallback and price rounding.

== Installation ==

1. Install and activate the plugin. WooCommerce must be active.
2. Go to WooCommerce → Currency Converter, add your currencies and their exchange rates.
3. Add the currency switcher with the `[afojet_currency_switcher]` shortcode or the "Currency Switcher (Afojet)" widget, or switch on the floating switcher.
4. On the Checkout tab, choose which currency shoppers pay in.

== Frequently Asked Questions ==

= Is this WooCommerce currency converter free? =

Yes. Unlimited currencies, the currency switcher, price conversion and checkout in the shopper's currency are all free. Currency Converter Pro adds automatic rates and extra options.

= How do I add a currency switcher to my store? =

Use the `[afojet_currency_switcher]` shortcode in any page, post or block, add the "Currency Switcher (Afojet)" widget, or turn on the floating switcher and the product-page switcher on the Switcher tab. Add `style="list"` to the shortcode to show links instead of a dropdown.

= How do I keep exchange rates up to date? =

Edit them on the Currencies tab whenever they change. Currency Converter Pro can update them automatically from four providers.

= Can customers pay in the currency they choose? =

Yes, if your payment gateway accepts that currency. You can also show converted prices while browsing and take payment in your base currency, so every payment method you already use keeps working.

= Does it convert shipping and coupons? =

Yes. Shipping rates, fixed cart and fixed product coupons, coupon minimum and maximum amounts and free-shipping minimums are converted to the selected currency.

= Does it work with variable products and the block checkout? =

Yes. Variable products, the classic cart and checkout, and the WooCommerce Cart and Checkout blocks are supported, and the plugin is HPOS compatible.

= Does it work with page caching? =

Exclude the `afojcc_currency` cookie from your cache, or vary the cache by it, so each shopper sees their own currency.

= Which currency are orders saved in? =

In the currency the shopper paid in. The base currency, rate and base total are saved with the order and shown on the order screen.

= Do WooCommerce reports convert currencies? =

No. WooCommerce Analytics totals orders as saved, so mixed-currency orders are not converted in reports.

== Screenshots ==

1. Shop prices in the shopper's currency, with the currency switcher and a price filter that follows the selected currency.
2. Add currencies and set your own exchange rate and decimals for each.
3. Currency switcher: dropdown or links, floating, on product pages, shortcode and widget.
4. Checkout currency: let shoppers pay in their currency, or take payment in your base currency.

== Changelog ==

= 1.0.1 =
* Fix: on WordPress 7.2 the product-page currency switcher broke the product layout (title and text squeezed one letter per line, price and switcher overlapping). WordPress 7.2 changed how HTML is filtered, which cut the switcher's markup short. The floating switcher and the widget are fixed the same way.
* Tested with WordPress 7.2.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.1 =
Fixes a broken product page layout on WordPress 7.2 when the product-page currency switcher is on. Recommended for all sites.
