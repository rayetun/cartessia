---
title: Introducing Cartessia
description: Five WooCommerce product blocks built to work with a keyboard and a screen reader from the first line of code. What they do, and why we built them.
pubDate: 2026-12-15
tags: [Announcement, WooCommerce]
cover: introducing-cartessia.webp
---

Cartessia is a free WordPress plugin that adds five product blocks to WooCommerce: variation swatches, quick view, a product customizer, a delivery date picker and a wishlist. It's [on WordPress.org](https://wordpress.org/plugins/cartessia/) now.

Most stores already have some version of these features, usually from plugins written years ago, and many of them stop working for people who don't use a mouse. A colour swatch that is only a coloured circle tells a screen-reader user nothing. A quick-view popup that doesn't move focus leaves a keyboard user stuck on the page behind it. A wishlist heart that fills in silently leaves you guessing whether the click did anything.

We built Cartessia so those things work for everyone by default, not as a setting you have to find.

## The five blocks

**Variation swatches.** Colour, image and button swatches for variable products. Each swatch is a radio button with a proper name, so a screen reader says "Sky, radio button, checked, 2 of 3" instead of nothing. On single product pages they replace WooCommerce's dropdowns automatically, and the dropdowns come back if JavaScript is off.

**Quick view.** Product details in a native `<dialog>`. The browser handles the hard parts: focus moves into the dialog, Escape closes it, and focus returns to the button that opened it. There are three layouts, and swatches and add to cart work inside.

**Product customizer.** Engraving text and priced add-on options such as gift wrap. The running total is announced every time it changes. Prices are signed on the server and checked again when the item goes into the cart, so nobody can change them in the browser's developer tools.

**Delivery date picker.** A calendar grid you can drive with the arrow keys, Page Up and Page Down. Unavailable dates are announced as unavailable rather than ignoring the click. Your lead time, booking window and blocked weekdays are enforced on the server too, and the chosen date is saved to the order.

**Wishlist.** A save button that uses `aria-pressed`, so assistive technology knows whether the product is saved. The label changes to "Remove from wishlist" and the heart fills. Guests save in their browser; signed-in customers keep their list across devices.

## How it's built

Every block renders on the server and is then enhanced with the WordPress Interactivity API. There's no jQuery, and each block loads its script only on pages that use it. Because the markup arrives complete, the blocks work before the script loads, which helps speed and screen readers alike.

Cartessia reads and writes order data only through WooCommerce's own functions, so it's compatible with High-Performance Order Storage. It sends nothing anywhere: no telemetry, no account, no external services.

## What "accessible" means here

Our target is WCAG 2.2 Level AA. Each block uses an established pattern from the WAI-ARIA Authoring Practices: radio groups for swatches, a modal dialog for quick view, a grid for the calendar, a toggle button for the wishlist. We run axe-core against every block and test each one by keyboard. Screen-reader testing with NVDA and VoiceOver is ongoing, block by block, and anything we find goes into a patch release.

Automated checks catch only part of what goes wrong, so we treat a clean scan as a starting point.

## Try it

The fastest way to see it is the [live preview](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/rayetun/cartessia/main/.wordpress-org/blueprints/blueprint.json), which opens a demo store in your browser with every block on one page. Nothing to install, and it resets when you close the tab.

When you're ready, [install Cartessia from WordPress.org](https://wordpress.org/plugins/cartessia/). The source is [on GitHub](https://github.com/rayetun/cartessia), and questions go to the [support forum](https://wordpress.org/support/plugin/cartessia/).
