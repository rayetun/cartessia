---
title: "WooCommerce quick view plugins compared: keyboard, focus and screen readers (tested)"
description: We opened the two most-installed quick view plugins and Cartessia's Quick View with the keyboard and checked where focus went, whether Escape worked and what a screen reader is told. One plugin failed almost every check.
pubDate: 2027-01-12
tags: [Quick view, Testing, WooCommerce]
cover: woocommerce-quick-view-plugins-accessibility-tested.webp
---

A quick view is a popup, and popups are where keyboard and screen-reader users most often get lost. If focus doesn't move into the popup, the next Tab lands on a product behind it. If Escape doesn't close it, there may be no obvious way out. If focus doesn't come back to the button afterwards, the shopper is sent to the top of the page and has to find their place in the product list again.

The [WAI-ARIA dialog pattern](https://www.w3.org/WAI/ARIA/apg/patterns/dialog-modal/) describes what should happen, and the browser's own `<dialog>` element now does most of it for you. We wanted to know how close the most-installed quick view plugins get.

## How we tested

**Tested on 29 December 2026** on a local development site: WordPress 7.2, WooCommerce 11.4.1, Hello Elementor 3.5.2 (a classic theme). Each plugin was installed from WordPress.org with its default settings, tested, then deactivated and deleted.

The two plugins are the most-installed quick view plugins on WordPress.org on the test date:

| Plugin | Version | Active installs |
|---|---|---|
| WPC Smart Quick View for WooCommerce | 4.4.5 | 80,000+ |
| YITH WooCommerce Quick View | 2.21.0 | 70,000+ |
| Cartessia (Quick View block) | 1.0.0 | new |

Both plugins add a button to every product on the shop page, so we tested on the shop page and opened the first product, a variable T-shirt. Cartessia's Quick View is a block you place yourself, so we tested it on a page that holds the block for the same T-shirt. That page has fewer other controls than the shop page, which is worth keeping in mind when reading the Tab counts.

A script drove Microsoft Edge 159 with Puppeteer and did the same steps each time: Tab to the first quick view button, press Enter, then record where focus went, read the popup's accessibility tree, press Tab 40 times and note where each press landed, run axe-core 4.14.1 on the open popup, press Escape and see where focus ended up.

## Results at a glance

| | WPC Smart Quick View 4.4.5 | YITH Quick View 2.21.0 | Cartessia 1.0.0 |
|---|---|---|---|
| Trigger has an accessible name | Yes, "Quick view" | No | Yes, "Quick view" |
| Popup exposed as a dialog | No | No | Yes, modal, named after the product |
| Focus moves into the popup | To the overlay container | No, stays on the button | Yes, to the Close button |
| Tab stays inside | Yes, within the overlay | No (34 of 40 presses outside) | Yes |
| Close button has a name | Yes, plus an icon character | No | Yes, "Close" |
| Escape closes | Yes | No | Yes |
| Focus returns to the trigger | Yes | No (lands on the page body) | Yes |
| New axe-core violations with popup open | None | Close link has no name | None |

## WPC Smart Quick View 4.4.5

The trigger is a real `<button>` named "Quick view", and every one of them was reachable with Tab and showed a visible focus outline. Pressing Enter opened the popup in about ten seconds on our slow test machine.

The popup is built with the Magnific Popup library. It isn't marked up as a dialog: there's no `role="dialog"`, no `aria-modal` and no accessible name, so a screen reader isn't told that a popup opened or what it's about. Focus moved to the popup's outer container rather than to a control inside it. From there, Tab reached the variation dropdown, quantity, Add to cart and the close button.

Focus did stay in the overlay. All 40 Tab presses landed on the popup's controls, the overlay itself, or the overlay's previous and next arrows, which move to the neighbouring product. None reached the shop page behind.

The close button's accessible name came out as an icon-font character followed by "×", with "Close (Esc)" as its description. Escape closed the popup, and focus went back to the Quick view button that opened it. That last part is the one many popups get wrong, and WPC gets it right.

## YITH WooCommerce Quick View 2.21.0

The trigger is a link with no text a screen reader can use. axe-core flagged all 11 Quick view links on the shop page under the rule "Links must have discernible text", and the accessibility tree showed them as links with no name. A screen-reader user hears "link" eleven times.

Pressing Enter opened the popup, but focus stayed on the link behind it. Of the next 40 Tab presses, 6 landed inside the popup and 34 on the page behind: product links, Add to cart buttons and other Quick view links. The popup isn't marked up as a dialog, and its close link has no accessible name either, which axe-core flagged with the popup open.

Escape didn't close the popup. Clicking the close link did, and focus then dropped to the page body, so a keyboard user starts again from the top of the page.

## Cartessia Quick View 1.0.0

Cartessia uses the native `<dialog>` element opened with `showModal()`. The accessibility tree showed a modal dialog named "AbleCart Demo Tee", taken from the product heading. Focus moved to the Close button when it opened, and a polite status message said "Product loaded." once the product details arrived. All 40 Tab presses stayed on the dialog's own controls, apart from the moments when focus passed to the browser's own toolbar between rounds, which is how a native modal dialog behaves. Escape closed it and focus returned to the Quick view button.

Two things we'd count against it. The trigger's name is just "Quick view", the same as WPC's. On a page with several Quick view buttons, a screen-reader user browsing a list of buttons hears "Quick view" for each one without the product name. And Cartessia's Quick View is a block, not an automatic button on every product in your shop. If you want a quick view on every product card, both plugins do that out of the box and Cartessia 1.0 doesn't.

## What to take from this

All three looked fine with a mouse. The differences only showed up when we put the mouse away, and axe-core caught only some of them: it flagged YITH's unnamed links, but had nothing to say about focus staying behind the popup or Escape not working. Those need a keyboard.

If you already run one of these plugins, the four checks in our [10-minute keyboard test](/blog/keyboard-test-woocommerce-product-page/) will tell you how it behaves on your theme. Report what you find on the plugin's support forum.

## FAQ

**What should happen when a quick view popup opens?**
Focus should move into the popup, Tab should stay inside it, Escape should close it, and focus should return to the button that opened it. Screen readers should be told it's a dialog and given its name, usually the product title.

**Is a `<div>` popup always inaccessible?**
No. A `<div>` with `role="dialog"`, `aria-modal="true"`, a name and careful focus management can work well. It's more code to get right, which is why the native `<dialog>` element is the easier route.

**Why does focus return matter so much?**
On a shop page with many products, returning focus to the button that opened the popup keeps the shopper's place. Without it, a keyboard user has to Tab through the header and every product before it again.

**Did axe-core find these problems?**
Some of them. It found YITH's links and close link with no accessible name. It didn't find focus staying behind a popup or Escape not closing it, because those depend on what happens after a key press.

## Sources

- [Dialog (Modal) Pattern](https://www.w3.org/WAI/ARIA/apg/patterns/dialog-modal/), WAI-ARIA Authoring Practices Guide
- [`<dialog>`: The Dialog element](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/dialog), MDN
- [Understanding SC 2.4.3 Focus Order](https://www.w3.org/WAI/WCAG22/Understanding/focus-order.html), W3C
- [Understanding SC 4.1.2 Name, Role, Value](https://www.w3.org/WAI/WCAG22/Understanding/name-role-value.html), W3C
- Plugin pages on WordPress.org: [WPC Smart Quick View](https://wordpress.org/plugins/woo-smart-quick-view/), [YITH WooCommerce Quick View](https://wordpress.org/plugins/yith-woocommerce-quick-view/)
