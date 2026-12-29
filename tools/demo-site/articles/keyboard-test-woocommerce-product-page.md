---
title: Test a WooCommerce product page with only a keyboard in 10 minutes
description: Put the mouse away and try to buy something. A step-by-step check of swatches, popups, add-ons and the cart, with what a pass and a fail look like at each step.
pubDate: 2027-01-26
tags: [Testing, Keyboard, WooCommerce]
cover: keyboard-test-woocommerce-product-page.webp
---

You don't need an audit to find the worst problems on a product page. Ten minutes with the keyboard will show you most of the places where a customer gets stuck, and you can do it on your own store this afternoon.

Pick one product with variations, open its page in a normal browser window, and put the mouse somewhere you can't reach it.

## The keys you need

- **Tab** moves to the next control, **Shift+Tab** to the previous one.
- **Enter** follows links and presses buttons.
- **Space** presses buttons, ticks checkboxes and selects radio buttons.
- **Arrow keys** move between radio buttons, through dropdown options and around calendars.
- **Escape** closes popups and menus.

On a Mac, Safari skips links and some buttons when you press Tab until you turn on "Press Tab to highlight each item on a webpage" in Safari's settings (Advanced). Chrome, Edge and Firefox don't need any setting.

## Minute 1: can you see where you are?

Press Tab a few times from the top of the page. Each time, something on the page should show clearly that it has focus: an outline, a ring, a change of colour. If focus disappears into the header and you can't tell where it went, that's a fail of WCAG 2.4.7 Focus Visible, and every step after this one gets harder.

Also watch for a sticky header or a cookie bar covering the focused element. WCAG 2.2 added 2.4.11 Focus Not Obscured for exactly this.

## Minutes 2–3: choose a variation

Tab to the colour and size options.

- **Dropdowns** (WooCommerce's default): you should land on each `<select>`, and the arrow keys should change the option. These almost always pass, because the browser does the work.
- **Swatches**: this is where plugins differ most. Check that you can reach the swatches at all. Then check that you can choose one: try Space, Enter and the arrow keys.

When we [tested four popular swatch plugins](/blog/variation-swatch-plugins-compared-accessibility/), two of them couldn't be reached with Tab at all. A keyboard user on those pages can't choose a colour, so they can't add the product to the cart.

If a screen reader is running, it should say the name of each option ("Sky") and whether it's selected. If you don't have one on, at least hover the mouse briefly at the end of the test and check each swatch has a visible name or tooltip, not only a colour.

## Minute 4: add-ons and custom fields

If the product has engraving text, gift wrap or other options, Tab through them. Each field should have a visible label that stays on screen while you type. Placeholder text inside the box doesn't count, because it vanishes. Tick a checkbox with Space. If the price changes, notice whether anything other than the number changed. A screen reader user won't hear a new total unless the page announces it.

## Minutes 5–6: quick view and other popups

Go to a shop or category page and find a quick-view button. Press Enter on it and check four things:

1. **Focus moves into the popup.** The next Tab should land on something inside it, usually the close button or the first control.
2. **Focus stays inside.** Keep pressing Tab. You shouldn't wander off to links on the page behind.
3. **Escape closes it.**
4. **Focus comes back** to the button you pressed. If it jumps to the top of the page, the customer has lost their place in the product list.

The same four checks apply to a mini-cart drawer, a size guide, a newsletter popup and a wishlist "added" message.

## Minute 7: the wishlist button

Tab to the wishlist button and press Enter. Something should confirm it worked: the button's text changes, a message appears, or both. Now press Enter again. Can you remove the item the same way? A heart that only changes colour gives no confirmation to someone who can't see it, and no cue to anyone who doesn't notice colour changes.

## Minute 8: delivery date or other date fields

If there's a date picker, Tab to it and try to choose a date without the mouse. Either you can type a date into the field, or the calendar opens and the arrow keys move between days. If the calendar opens but the keys do nothing, or it closes as soon as you press Tab, a keyboard user can't choose a date. More on this in [native date input vs a custom calendar](/blog/delivery-date-picker-native-vs-custom/).

## Minutes 9–10: add to cart and keep going

Tab to the quantity field, change it with the arrow keys or by typing, then press Enter on Add to cart. Check that you can tell it worked: a notice at the top of the page, a cart count that changes, or a message near the button. Then Tab to the cart link and carry on to the cart page.

If you got this far, try the same thing on your phone with a Bluetooth keyboard, or on a narrow browser window. Menus and drawers often behave differently on small screens.

## What to write down

For each step, note pass or fail and which plugin or theme part was responsible. You can usually tell from the CSS class names in the browser's inspector, or by deactivating plugins one at a time on a staging copy. That list is the start of your fix plan and of your accessibility statement.

This test won't tell you what a screen reader says, and it won't check colour contrast. An automated scan with [axe DevTools](https://www.deque.com/axe/devtools/) or [WAVE](https://wave.webaim.org/) covers contrast and missing labels in a minute. But a scan can pass a swatch that no keyboard can reach. In our own tests, axe-core reported no new problems for the two swatch plugins that keyboard users couldn't use at all. Do both.

## FAQ

**Do I need a screen reader to test keyboard access?**
No. Keyboard testing needs nothing but the keyboard. A screen reader adds a second layer: it tells you what each control is called and whether changes are announced. NVDA is free on Windows and VoiceOver is built into macOS and iOS if you want to try that next.

**My theme passes but one plugin fails. What now?**
Check the plugin's settings for an accessibility or keyboard option, then ask its support forum. If it can't be fixed, replace that one component. You don't need to change the whole stack.

**Is this enough for the European Accessibility Act?**
No single test is. The EAA points to EN 301 549, which includes WCAG 2.1 AA. Keyboard access is one part of that. See [what the EAA means for WooCommerce stores](/blog/european-accessibility-act-woocommerce/).

**How often should I repeat it?**
After any change to your theme or a product-page plugin, and before a big sale. It takes ten minutes, so it's cheap to repeat.

## Sources

- [Understanding SC 2.1.1 Keyboard](https://www.w3.org/WAI/WCAG22/Understanding/keyboard.html), W3C
- [Understanding SC 2.4.7 Focus Visible](https://www.w3.org/WAI/WCAG22/Understanding/focus-visible.html), W3C
- [Understanding SC 2.4.11 Focus Not Obscured (Minimum)](https://www.w3.org/WAI/WCAG22/Understanding/focus-not-obscured-minimum.html), W3C
- [Dialog (Modal) Pattern](https://www.w3.org/WAI/ARIA/apg/patterns/dialog-modal/), WAI-ARIA Authoring Practices Guide
- [Keyboard Accessibility](https://webaim.org/techniques/keyboard/), WebAIM
