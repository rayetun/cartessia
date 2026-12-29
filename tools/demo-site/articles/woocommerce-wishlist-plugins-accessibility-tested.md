---
title: WooCommerce wishlist plugins compared for accessibility (tested)
description: A wishlist button is one control with one job, and it still goes wrong. We pressed the save button in YITH, TI and Cartessia with the keyboard and recorded what changed, where focus went and what assistive technology was told.
pubDate: 2027-01-08
tags: [Wishlist, Testing, WooCommerce]
cover: woocommerce-wishlist-plugins-accessibility-tested.webp
---

A wishlist button looks like the simplest control on a product page: press it and the product is saved. For a screen-reader user, the questions are whether the button has a name, whether it says if the product is already saved, and whether anything confirms that pressing it worked. For a keyboard user, the question is whether focus is still on the button afterwards, so they can carry on from where they were.

We tested the two most-installed wishlist plugins on WordPress.org and Cartessia's Wishlist block against those questions.

## How we tested

**Tested on 29 December 2026** on a local development site: WordPress 7.2, WooCommerce 11.4.1 and the classic Hello Elementor theme (3.5.2). Each plugin was installed from WordPress.org with default settings, tested as a logged-out guest, then deactivated and deleted.

| Plugin | Version | Active installs |
|---|---|---|
| YITH WooCommerce Wishlist | 4.22.1 | 400,000+ |
| TI WooCommerce Wishlist | 2.15.1 | 100,000+ |
| Cartessia (Wishlist block) | 1.0.0 | new |

Both plugins add their button to the product page automatically, so we tested them on the page of a variable T-shirt, and again on a simple product (a mug). Cartessia's Wishlist is a block, so we tested it on a page holding the block for the same T-shirt.

A script drove Microsoft Edge 159 with Puppeteer. It pressed Tab until it reached the wishlist button, read the button's role, name and state from the accessibility tree, pressed Enter, waited for the page to settle, then recorded where focus was, what the button now said, any live-region announcements and any popups or browser alerts. axe-core 4.14.1 ran before and after.

## Results at a glance

| | YITH Wishlist 4.22.1 | TI Wishlist 2.15.1 | Cartessia 1.0.0 |
|---|---|---|---|
| Reachable with Tab, visible focus | Yes | Yes | Yes |
| Role and name before | button, "Add to wishlist" | button, "Add to Wishlist" | button, "Add to wishlist" |
| Exposes saved state | No | Yes, `aria-pressed` | Yes, `aria-pressed` |
| After Enter, focus is on | The page body | (see below) | The same button |
| After Enter, the button is | A link wrapping a button, "Remove from list" | (see below) | "Remove from wishlist", pressed |
| Confirmation announced | No (shown on screen only) | (see below) | No separate announcement |
| New axe-core violations | None | One on the variable product | None |

## YITH WooCommerce Wishlist 4.22.1

Before pressing, the button was a real `<button>` named "Add to wishlist", reachable with Tab and with a visible focus outline. It doesn't expose whether the product is saved: there's no `aria-pressed`, so the state only shows in the label.

Pressing Enter worked, on both the variable and the simple product. The plugin then replaced the button with a new element: a link wrapping a button, both named "Remove from list". Because the original button was removed from the page, keyboard focus fell back to the page body. A keyboard user who wants to carry on has to Tab from the top of the page again, and a screen-reader user hears nothing about the change.

A message appeared on screen: `"AbleCart Demo Tee" has been added to your "" list!` It wasn't in a live region, so screen readers aren't told, and with the default settings the list name in the message was empty.

With YITH active, the product page loaded 831 KB of JavaScript from the plugin's folder. That's everything the plugin sent to the page, not just what the button needs. There's more on this in our [Interactivity API vs jQuery comparison](/blog/interactivity-api-vs-jquery-storefront-plugins/).

## TI WooCommerce Wishlist 2.15.1

TI's markup is the most accessibility-aware of the two plugins. The button is a link with `role="button"`, `tabindex="0"`, an `aria-label` of "Add to Wishlist" and `aria-pressed="false"`, and the plugin adds its own polite live region to the page.

What happened when we pressed it depended on the product:

- **On the variable product,** with no colour chosen yet, pressing Enter opened a browser `alert()` saying "Please select some product options before adding this product to your wishlist." A browser alert is read by screen readers and takes focus, so the message does reach the user, but it's a blocking popup rather than an inline message. Before a colour is chosen, the button's text is pale pink on white at a contrast of 2.19:1, which axe-core flagged. WCAG exempts controls that are disabled, but this button is still focusable and still responds, so we'd count it.
- **On the simple product,** the request to save the product failed on our test site with an HTTP 409 response, and TI showed a browser alert: "Unable to update wishlist. Please try again." We couldn't rule out a conflict with something else on our development site, so we're not counting this against TI. It does mean we couldn't measure what TI's button and live region do after a successful save.

If you run TI, check the step we couldn't: press the button with a screen reader running and listen for the announcement in its live region.

## Cartessia Wishlist 1.0.0

The button is a `<button>` with `aria-pressed`. After Enter, its name changed to "Remove from wishlist", `aria-pressed` became true. Focus stayed on the button, so pressing Enter again removed the product. A second Wishlist button for the same product on the page updated at the same time, and the Wishlist items block below added the product. Guests' lists are stored in the browser; signed-in customers' lists are saved to their account.

We'd note three things against it. There's no separate spoken confirmation: a screen reader reports the new name and pressed state of the focused button, which is the standard toggle-button pattern, but nothing says "Saved to your wishlist" in so many words. The first time we ran the test, on a badly overloaded machine, the button was pressed before its script had loaded and nothing happened. And Cartessia's Wishlist is a block you place yourself. Both YITH and TI add a button to every product page and shop card automatically, and they include wishlist pages and sharing that Cartessia 1.0 doesn't have.

## What to check on your own store

Press Tab until you reach your wishlist button, press Enter, then press Tab once more. If focus jumps to the top of the page or the header, the button was replaced rather than updated. Then check the confirmation: if it only appears as text on screen, ask the plugin's support forum whether it can be placed in a live region. The [10-minute keyboard test](/blog/keyboard-test-woocommerce-product-page/) covers the rest of the product page.

## FAQ

**What's the accessible pattern for a wishlist button?**
A toggle button: a `<button>` with `aria-pressed="true"` or `"false"`, and a name that makes sense in both states. Focus should stay on it after it's pressed, so the user can undo the action straight away.

**Is a browser alert() accessible?**
Screen readers read alerts, and keyboard users can dismiss them with Enter. But an alert blocks the page and can't be styled or translated by your theme. An inline message in a live region does the same job with less interruption.

**Why does it matter where focus goes after pressing the button?**
If the button is removed and replaced, focus usually drops to the top of the page. A keyboard user then has to Tab through the whole header to get back, and a screen-reader user loses their place.

**Did axe-core catch these problems?**
It caught the low-contrast text on TI's button before a colour is chosen. It didn't catch focus being lost after YITH's button was pressed, or the confirmation message being missed by screen readers.

## Sources

- [Button Pattern (toggle buttons)](https://www.w3.org/WAI/ARIA/apg/patterns/button/), WAI-ARIA Authoring Practices Guide
- [Understanding SC 4.1.3 Status Messages](https://www.w3.org/WAI/WCAG22/Understanding/status-messages.html), W3C
- [Understanding SC 2.4.3 Focus Order](https://www.w3.org/WAI/WCAG22/Understanding/focus-order.html), W3C
- [Understanding SC 1.4.3 Contrast (Minimum)](https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum.html), W3C
- Plugin pages on WordPress.org: [YITH WooCommerce Wishlist](https://wordpress.org/plugins/yith-woocommerce-wishlist/), [TI WooCommerce Wishlist](https://wordpress.org/plugins/ti-woocommerce-wishlist/)
