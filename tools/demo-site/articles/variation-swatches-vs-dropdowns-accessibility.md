---
title: "Variation swatches vs dropdowns: which is more accessible for shoppers?"
description: WooCommerce's default dropdown is hard to break. Swatches are easier to see and quicker to use, but only when they're built as real controls. What we measured, and how to choose.
pubDate: 2027-01-05
tags: [Swatches, Accessibility, WooCommerce]
cover: variation-swatches-vs-dropdowns-accessibility.webp
---

Out of the box, WooCommerce shows each product attribute as a dropdown: Color, then a `<select>` with "Choose an option", Black, Sand, Sky. Swatch plugins replace that with a row of coloured circles or labelled buttons. Shoppers can see the choices at a glance, which is why so many stores install one.

So which is more accessible? The dropdown is the safer default, and a well-built swatch is the better experience. The catch is that many swatch plugins aren't well built.

## What the dropdown gets right

A native `<select>` comes with everything assistive technology needs, for free:

- It's in the Tab order.
- Its label ("Color") is tied to it, so assistive technology gets a combo box named "Color" with the current value "Choose an option".
- The arrow keys change the option, and the browser handles the rest.
- Every option has a text name.

We checked this on 29 December 2026 on a WooCommerce 11.4.1 product page with a classic theme. The dropdown was the 8th Tab stop on the page, focus drew a 3px outline, the accessibility tree showed a combobox named "Color" with four options, and two presses of the Right Arrow moved the selection from nothing to Black to Sand.

What the dropdown doesn't do is announce what happens next. When a variation is chosen, WooCommerce may update the price, stock message and image elsewhere on the page. In our test, nothing was sent to a live region when the colour changed. Only resetting the selection with the "Clear" link produced an announcement.

The dropdown also has usability costs for everyone. You can't see the options until you open it, and colour names alone don't show what "Sand" looks like. Baymard Institute's research recommends [buttons rather than dropdowns for size selection](https://baymard.com/blog/use-buttons-for-size-selection) for these reasons.

## What a swatch has to do to match it

A swatch replaces a control the browser builds for you with one somebody built by hand. To be as accessible as the dropdown, it has to put back everything the `<select>` gave you:

1. **Be focusable.** A real `<button>` or `<input type="radio">`, or an element with `tabindex`.
2. **Have a role.** Radio buttons are the closest match, because only one colour can be chosen. Toggle buttons with `aria-pressed` also work.
3. **Have a name that isn't the colour.** "Sky", not a blue circle. WCAG 1.4.1 says colour can't be the only way information is conveyed, and a screen reader can't describe a hex value anyway.
4. **Say which one is selected,** with `aria-checked` or `aria-pressed`, and show it with more than a colour change.
5. **Be grouped and labelled,** so "Color" is read as the name of the set.
6. **Work with the expected keys.** Space selects a radio button; the arrow keys move within a group.
7. **Announce the result** when choosing a swatch changes the price or stock elsewhere on the page.

## What we measured in real plugins

We ran the four most-installed swatch plugins on WordPress.org through the same test. The [full results are in a separate article](/blog/variation-swatch-plugins-compared-accessibility/); the short version:

- **Two of the four couldn't be reached with Tab at all.** Their swatches are `<div>` elements with click handlers. A keyboard user can't choose a colour, so they can't buy the product.
- **Two could be used with the keyboard.** One exposes each swatch as a radio button, the other as a toggle button. Neither grouped the swatches under the "Color" label or supported the arrow keys, and neither announced the choice.
- **axe-core reported no new violations for any of them,** including the two that keyboards couldn't reach.

That last point matters if you're choosing a plugin from a scan report. A clean automated result tells you nothing about whether the swatch can be operated.

## So which should you use?

**Keep the dropdown** if your swatch plugin fails the keyboard test, or if an attribute has many options (shoe sizes, for example) and a long row of buttons would be harder to scan than a list.

**Use swatches** for colour and short attributes like size, if they pass these checks on your own theme:

- Tab reaches the swatches, and focus is clearly visible on each.
- Space (and ideally the arrow keys) chooses one.
- Each swatch has a text name you can find, such as a visible label, a tooltip or text that a screen reader reads.
- The selected swatch looks different in a way that doesn't rely on colour alone, such as a ring or a check mark.

The [10-minute keyboard test](/blog/keyboard-test-woocommerce-product-page/) covers this and the rest of the product page.

## How Cartessia does it

Cartessia's swatches are buttons with `role="radio"` inside a radio group named after the attribute. Only one swatch is in the Tab order at a time and the arrow keys move between them, so the colour row is a single Tab stop like the dropdown it replaces. Each choice is announced in a polite live region ("Sky, selected"), and the original WooCommerce dropdowns stay in the page, so they come back if JavaScript doesn't load.

It isn't the only correct way to build a swatch. It's the [WAI-ARIA radio group pattern](https://www.w3.org/WAI/ARIA/apg/patterns/radio/) applied to WooCommerce variations, and you can [try it in the live preview](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/rayetun/cartessia/main/.wordpress-org/blueprints/blueprint.json) with your keyboard.

## FAQ

**Are WooCommerce's default variation dropdowns accessible?**
Mostly, yes. They're native `<select>` elements with labels, so they work with a keyboard and screen readers. The gap is that price and stock changes after a selection aren't announced.

**Are colour swatches a WCAG failure?**
Not by themselves. They fail when colour is the only way to identify an option (WCAG 1.4.1), when they can't be reached or operated by keyboard (2.1.1), or when they have no accessible name or role (4.1.2).

**Should a swatch be a radio button or a button?**
Either can be correct. Radio buttons tell the user the options are mutually exclusive and how many there are. Toggle buttons with `aria-pressed` work too, but don't express the group.

**How can I check my own swatches quickly?**
Press Tab until you reach them. If you can't, or Space doesn't select one, they fail. Then run a screen reader, or check the browser's accessibility inspector, to see whether each swatch has a name.

## Sources

- [Radio Group Pattern](https://www.w3.org/WAI/ARIA/apg/patterns/radio/), WAI-ARIA Authoring Practices Guide
- [Understanding SC 1.4.1 Use of Color](https://www.w3.org/WAI/WCAG22/Understanding/use-of-color.html), W3C
- [Understanding SC 4.1.2 Name, Role, Value](https://www.w3.org/WAI/WCAG22/Understanding/name-role-value.html), W3C
- [Understanding SC 4.1.3 Status Messages](https://www.w3.org/WAI/WCAG22/Understanding/status-messages.html), W3C
- [Use buttons for size selection](https://baymard.com/blog/use-buttons-for-size-selection), Baymard Institute
- [`<select>`: The HTML Select element](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/select), MDN
