---
title: "Interactivity API vs jQuery storefront plugins: speed and accessibility"
description: We measured how much JavaScript ten WooCommerce storefront plugins load on a product page, and compared it with what they got right for keyboard and screen-reader users. The framework matters less than you'd think for accessibility, and more for weight.
pubDate: 2027-01-29
tags: [Performance, Interactivity API, WooCommerce]
cover: interactivity-api-vs-jquery-storefront-plugins.webp
---

Most WooCommerce storefront plugins were written with jQuery, because for years that was how WordPress front ends worked. Since WordPress 6.5 there's another option: the [Interactivity API](https://developer.wordpress.org/block-editor/reference-guides/interactivity-api/), a small framework built into core. The server renders the HTML, and directives in that HTML tell a shared script what to do when the shopper clicks or types. Each block's code loads as a JavaScript module, only on pages that use it.

Cartessia is built on the Interactivity API, so we have an interest here. We stuck to two questions we could measure: how much JavaScript does each plugin load, and does the choice of framework predict how accessible the result is?

## What we measured

On 29 December 2026 we ran ten storefront plugins and Cartessia 1.0.0 through the same test script on a local WordPress 7.2 site with WooCommerce 11.4.1 and the classic Hello Elementor theme. For each one, the script recorded every file the browser loaded from that plugin's own folder and its uncompressed size, read from the browser's Resource Timing API. It then ran our keyboard, screen-reader and axe-core checks. The accessibility results are written up in our comparisons of [swatches](/blog/variation-swatch-plugins-compared-accessibility/), [quick view](/blog/woocommerce-quick-view-plugins-accessibility-tested/) and [wishlists](/blog/woocommerce-wishlist-plugins-accessibility-tested/).

Sizes are what each plugin itself added. They don't include jQuery, React or other libraries that WordPress core provides, and they're uncompressed, so the bytes sent over the network with gzip or Brotli would be smaller. We didn't time page loads per plugin: our test server was too slow for timings to mean anything.

## JavaScript and CSS each plugin added

| Plugin | Version | Plugin JS | Plugin CSS | Built on |
|---|---|---|---|---|
| Variation Swatches (GetWooPlugins) | 2.7.0 | 37.5 KB | 43.6 KB | jQuery |
| Variation Swatches (CartFlows) | 1.0.15 | 17.0 KB | 7.3 KB | jQuery |
| WCBoost – Variation Swatches | 1.1.6 | 7.2 KB | 9.2 KB | jQuery |
| Variation Swatches (AovUp) | 2.2.10 | 16.4 KB | 129.7 KB | jQuery |
| **Cartessia swatches** | 1.0.0 | **1.7 KB** | 8.8 KB | Interactivity API |
| WPC Smart Quick View | 4.4.5 | 100.3 KB | 42.3 KB | jQuery, Slick, Magnific Popup |
| YITH WooCommerce Quick View | 2.21.0 | 4.7 KB | 11.1 KB | jQuery |
| YITH WooCommerce Wishlist | 4.22.1 | 831.0 KB | 64.3 KB | React components and jQuery |
| TI WooCommerce Wishlist | 2.15.1 | 93.8 KB | 36.3 KB | jQuery |
| **Cartessia, all five blocks on one page** | 1.0.0 | **20.5 KB** | 6.7 KB | Interactivity API |

KB here means 1,000 bytes. The two add-on and delivery-date plugins we tested are left out of this table because they load their scripts on different pages (checkout, for one) and the numbers wouldn't compare like for like.

**The Interactivity API code is small because the framework is shared.** Cartessia's swatch script is 1.7 KB because the runtime it relies on ships with WordPress and is loaded once for every block that uses it. The same page with all five Cartessia blocks loaded six small modules adding up to 20.5 KB.

**jQuery itself costs nothing extra on a classic product page.** On our test page, WooCommerce had already loaded jQuery for its own variation form, so a jQuery plugin didn't add the library. What made the jQuery plugins heavier was their own code and the libraries they bundle. WPC Smart Quick View, for example, loads a carousel (Slick), a popup library (Magnific Popup) and a custom scrollbar on the shop page.

**The heaviest plugin wasn't a jQuery plugin.** YITH WooCommerce Wishlist 4.22.1 loaded 831 KB of JavaScript from its own folder on the product page, everything the plugin sent there and not just its Add to wishlist button. Most of it was a single 549 KB component bundle, loaded alongside its older jQuery scripts. Framework choice alone doesn't decide weight; how a plugin is packaged does.

**CSS varies just as much.** The AovUp swatch plugin added 129.7 KB of CSS to the product page for three swatches.

One finding counts against us: on the product page, Cartessia 1.0.0 also loaded the stylesheets for its Quick View and Delivery Date blocks (6.7 KB together), even though neither block was on that page. The scripts load only where a block is used; those stylesheets don't yet.

## Does the framework predict accessibility?

No. Here's how the same checks came out, grouped by framework:

- **jQuery plugins that did well on our checks.** WPC Smart Quick View returned focus to the Quick view button when the popup closed and closed on Escape. The GetWooPlugins swatches exposed each swatch as a radio button with a name and were reachable with Tab. TI WooCommerce Wishlist uses a real toggle button with `aria-pressed` and has its own live region.
- **jQuery plugins that didn't.** Two of the four swatch plugins couldn't be reached with the keyboard at all. YITH Quick View's links had no accessible names and Escape didn't close its popup.
- **The React-based plugin.** YITH Wishlist's button replaced itself after it was pressed, and keyboard focus fell back to the page body.
- **The Interactivity API plugin.** Cartessia's blocks passed the checks we ran, which isn't surprising, since we wrote them to pass these checks.

Accessibility comes from the markup and the focus handling the developer writes. jQuery doesn't stop anyone writing a radio group, and the Interactivity API doesn't write one for you.

## Where the Interactivity API does help

There are two indirect effects we think are real.

**Server-rendered markup is there before the script runs.** With the Interactivity API, the block's full HTML, including roles, names and states, is in the page the server sends. A screen reader can read it straight away, and if the script fails, a well-built block still shows something usable. Cartessia's swatches keep WooCommerce's own dropdowns in the page as a fallback for exactly that reason.

**State and markup stay in step.** Directives tie attributes such as `aria-pressed` and `aria-checked` to the block's state, so when the state changes the attribute changes with it. With hand-written jQuery, it's easy to change a CSS class and forget the ARIA attribute next to it. We saw that pattern in the CartFlows swatches: after a click, the plugin showed the chosen colour's name on screen, but nothing in the accessibility tree marked any swatch as selected.

One caution from our own testing: until the module has loaded, an Interactivity API button does nothing. On our overloaded test machine, one early run pressed Cartessia's wishlist button before its script had loaded, and nothing happened. On a normal server the gap is short, but it exists, just as it does for any script-driven button.

## FAQ

**Is the WordPress Interactivity API faster than jQuery?**
It usually means less code per feature, because the runtime is shared and each block loads only its own small module on pages that use it. In our measurements, Cartessia's swatch script was 1.7 KB against 7.2–37.5 KB for four jQuery swatch plugins. Whether a page is faster overall depends on everything else on it.

**Do I need to remove jQuery from my store?**
On a classic WooCommerce theme, WooCommerce itself loads jQuery on product pages, so removing it isn't practical or necessary. Look instead at what each plugin bundles on top.

**Does using the Interactivity API make a plugin accessible?**
No. It makes some things easier, such as keeping ARIA attributes in step with state, but the developer still has to choose the right roles, names and focus behaviour.

**How can I measure plugin weight on my own store?**
Open your browser's developer tools, go to the Network panel, filter by the plugin's folder name (for example `/plugins/woo-smart-quick-view/`) and reload the page. The size column shows what each file costs.

## Sources

- [Interactivity API reference](https://developer.wordpress.org/block-editor/reference-guides/interactivity-api/), WordPress Developer Resources
- [Interactivity API in 6.5](https://make.wordpress.org/core/2024/03/04/interactivity-api-dev-note/), Make WordPress Core
- [Script Modules in 6.5](https://make.wordpress.org/core/2024/03/04/script-modules-in-6-5/), Make WordPress Core
- [Resource Timing API](https://developer.mozilla.org/en-US/docs/Web/API/Performance_API/Resource_timing), MDN
