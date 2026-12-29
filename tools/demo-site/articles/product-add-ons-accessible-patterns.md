---
title: "Product add-ons and custom fields: accessible patterns for engraving and gift options"
description: Engraving text, gift wrap and other product options are ordinary form fields, and they fail in ordinary ways. The patterns that work, and what we measured in a popular add-ons plugin and in Cartessia's customizer.
pubDate: 2027-01-22
tags: [Product add-ons, Forms, WooCommerce]
cover: product-add-ons-accessible-patterns.webp
---

Product add-ons are the extra fields on a product page: a line of engraving, a gift message, a choice of wrapping, a box to tick for a gift receipt. Plugins that add them are popular because WooCommerce doesn't include them.

These fields are a form, and forms are one of the best-understood areas of web accessibility. The same few rules cover nearly every case. The problems we see on stores come from fields that look labelled but aren't, and from prices that change without telling anyone.

## The patterns that work

**1. A label tied to every field.** Each input needs a `<label for="…">` pointing at its `id`, or a label wrapped around it. A label that sits next to a field in the layout but isn't connected to it looks fine and gives a screen reader nothing. WCAG 1.3.1 and 3.3.2 both cover this, and the W3C's [forms tutorial](https://www.w3.org/WAI/tutorials/forms/labels/) shows the markup.

**2. Placeholder text is a hint, not a label.** "Up to 30 characters" in the box disappears as soon as the shopper types, and it's often pale and hard to read. Put limits and instructions in visible text near the field and connect them with `aria-describedby`.

**3. Group related choices.** Gift wrap options ("None", "Standard", "Premium") are one question with several answers. Use radio buttons inside a `<fieldset>` with a `<legend>`, or an element with `role="radiogroup"` and a name, so the question is read with each answer. See the W3C's [grouping controls tutorial](https://www.w3.org/WAI/tutorials/forms/grouping/).

**4. Put the price in the name.** If an option costs extra, "Standard gift wrap (+$4.00)" should be the option's accessible name, not a separate piece of text the screen reader may skip.

**5. Announce the new total.** When an option changes the price, sighted shoppers see the total update. Screen-reader users need the same change announced, usually with a polite live region (WCAG 4.1.3 Status Messages).

**6. Say what went wrong, next to the field.** If engraving is too long or a required option is missing, the error should name the field and the problem, appear next to it, and be announced (WCAG 3.3.1).

## What we measured

**Tested on 29 December 2026** on a local site running WordPress 7.2, WooCommerce 11.4.1 and the classic Hello Elementor theme. We used our standard script: Tab through the page, read the accessibility tree, type into the text field, tick or choose an option, record any announcements, and run axe-core 4.14.1.

We picked one of the two most-installed product add-on plugins on WordPress.org (both had 30,000+ active installs on the test date) and compared it with Cartessia's Live Product Customizer.

### Extra Product Options For WooCommerce (ThemeHigh) 3.4.0

We added two fields with the plugin's own settings classes: a text field titled "Engraving text" with a 30-character limit and the placeholder "Up to 30 characters", and a checkbox titled "Add gift wrap". The free version doesn't support a price per field, so no total changes.

- **Both fields were reachable with Tab** and showed a visible focus outline. Typing and ticking the box with Space both worked.
- **Neither field's visible title was connected to it.** The titles are rendered as `<label>` elements without a `for` attribute, in a separate table cell, so the browser didn't treat them as labels.
- **The text field's accessible name came from its placeholder,** "Up to 30 characters". A screen-reader user hears the hint and never hears "Engraving text".
- **The checkbox had no accessible name at all.** axe-core reported it as a critical "Form elements must have labels" violation. A screen-reader user hears "checkbox, not checked" with no idea what it's for.
- **The plugin loaded 166 KB of JavaScript** on the product page, most of it an input-mask library (145 KB) and a time picker, although neither field used them.

The fix for the labels is small: a `for` attribute matching each input's `id`. We'd raise it on the plugin's support forum if we used it.

We didn't test the plugin's other field types, its paid version or the second plugin tied for installs, Product Addons for WooCommerce by Acowebs.

### Cartessia Live Product Customizer 1.0.0

We tested the block configured with an engraving field (+$3.00, 30 characters) and a gift wrap choice with two priced options.

- **The text field's name includes its price:** "Engraving text (+$3.00)".
- **Gift wrap is a radio group** with "None" selected by default, and each option's name includes its price: "Standard gift wrap (+$4.00)", "Premium gift wrap (+$8.00)". Only the selected option is in the Tab order, so the group is a single Tab stop.
- **The total is announced.** Typing one letter of engraving changed the total, and a polite live region said "Total: $17.00".
- **axe-core reported no violations** in the block.

Where it falls short: the customizer offers one text field and one set of options. Plugins like ThemeHigh's offer many field types (dropdowns, multiple text fields, date and colour pickers, conditional fields) that Cartessia 1.0 doesn't. And like the delivery date picker, the customizer adds its own Add to cart button, so using both blocks on one product gives you two.

## A quick check for your own product page

1. Click on each field's visible label. If the cursor doesn't move into the field (or the box doesn't tick), the label isn't connected.
2. Tab to each field with a screen reader on, or open the browser's accessibility inspector, and check the name it reads is the visible label, not the placeholder.
3. Choose a priced option and listen for the new total.
4. Type too much into a limited field and submit, and check the error names the field.

## FAQ

**Is placeholder text enough to label a product field?**
No. It disappears when the shopper types, it's usually low contrast, and if it's the only name a screen reader gets, users hear the hint instead of the question. Use a visible, connected label and keep the placeholder for an example.

**Should gift options be checkboxes or radio buttons?**
Checkboxes when each option can be chosen independently ("Add a gift receipt"). Radio buttons when the shopper picks one from several ("No wrap", "Standard", "Premium"). Either way, group them and name the group.

**How should a changing price be announced?**
Put the total in, or copy it to, an element with `role="status"` or `aria-live="polite"`. Screen readers then read the new total after the shopper's action, without moving focus.

**Did axe-core catch the problems in the add-ons plugin?**
It caught the checkbox with no name. It didn't flag the text field, because a placeholder counts as an accessible name for automated tools, even though the visible title wasn't connected.

## Sources

- [Labeling Controls](https://www.w3.org/WAI/tutorials/forms/labels/), W3C Web Accessibility Tutorials
- [Grouping Controls](https://www.w3.org/WAI/tutorials/forms/grouping/), W3C Web Accessibility Tutorials
- [Understanding SC 3.3.2 Labels or Instructions](https://www.w3.org/WAI/WCAG22/Understanding/labels-or-instructions.html), W3C
- [Understanding SC 3.3.1 Error Identification](https://www.w3.org/WAI/WCAG22/Understanding/error-identification.html), W3C
- [Understanding SC 4.1.3 Status Messages](https://www.w3.org/WAI/WCAG22/Understanding/status-messages.html), W3C
- [Extra Product Options For WooCommerce](https://wordpress.org/plugins/woo-extra-product-options/), WordPress.org
