---
title: Variation swatch plugins compared for accessibility (tested)
description: We ran the four most-installed WooCommerce swatch plugins and Cartessia through the same keyboard, screen-reader and axe-core checks on one product page. Two of the four can't be used without a mouse.
pubDate: 2027-01-15
tags: [Swatches, Testing, WooCommerce]
cover: variation-swatch-plugins-compared-accessibility.webp
---

Swatches are the first thing a shopper touches on a variable product, and the easiest place to lock someone out. A row of coloured circles looks finished. Whether a keyboard can reach it, and whether a screen reader can name it, depends entirely on the markup underneath.

We took the four most-installed swatch plugins on WordPress.org and ran each one through the same script on the same product. Cartessia went through it too. This article reports only what the script measured.

## How we tested

**Tested on 29 December 2026** on a local development site: WordPress 7.2, WooCommerce 11.4.1 and the Hello Elementor theme (3.5.2, a classic theme). The site also runs other plugins we build and test, so we measured everything against the same page with no swatch plugin active.

The product was a T-shirt with one attribute, Color, and three terms: Black, Sand and Sky. For each plugin we turned the attribute into a colour swatch and gave the terms the same three colours, using the plugin's own settings fields. Everything else stayed on the plugin's defaults. Each plugin was installed from WordPress.org, tested, then deactivated and deleted before the next one.

A script drove Microsoft Edge 159 with Puppeteer and did the same things on every run:

1. **Tab walk.** Press Tab from the top of the page until focus loops, record every stop, and check whether each swatch was reached and whether focus changed its appearance.
2. **Accessibility tree.** Read the roles, names and states the browser exposes to assistive technology.
3. **Keyboard selection.** Tab to the first swatch, then press Enter, Space, Right Arrow and Right Arrow, checking which variation WooCommerce had selected after each key. (The first runs pressed Space first. We reran the two keyboard-reachable plugins and Cartessia with Enter first; the raw results of both rounds for the two plugins are saved.)
4. **Announcements.** Record every change to an ARIA live region while the swatches were used.
5. **axe-core 4.14.1** with the WCAG 2.0, 2.1 and 2.2 A/AA rules.

The raw results for every run are saved as JSON with the plugin version and date.

## The plugins

By active installs on WordPress.org on the day we tested:

| Plugin | Version | Active installs |
|---|---|---|
| Variation Swatches for WooCommerce (GetWooPlugins) | 2.7.0 | 300,000+ |
| Variation Swatches for WooCommerce – Color, Image & Size Swatches (CartFlows) | 1.0.15 | 200,000+ |
| WCBoost – Variation Swatches | 1.1.6 | 40,000+ |
| Variation Swatches for WooCommerce (AovUp) | 2.2.10 | 40,000+ |
| Cartessia | 1.0.0 | new |

The last two were tied, so we tested both. Three of the four share the name "Variation Swatches for WooCommerce", so we add the author's name to tell them apart.

## Results

| | Reach by Tab | Role exposed | Name exposed | Choose by keyboard | Change announced |
|---|---|---|---|---|---|
| GetWooPlugins 2.7.0 | Yes, 3 stops | radio | Yes (from `title`) | Enter, Space | No |
| CartFlows 1.0.15 | No | none | No | No | No |
| WCBoost 1.1.6 | Yes, 3 stops | toggle button | Yes (`aria-label`) | Enter, Space | No |
| AovUp 2.2.10 | No | none | Text only | No | No |
| Cartessia 1.0.0 | Yes, 1 stop | radio in a named radio group | Yes | Enter, Space, arrow keys | Yes |

### Variation Swatches for WooCommerce (GetWooPlugins) 2.7.0

Each swatch is a list item with `role="radio"`, `tabindex="0"` and the colour name in a `title` attribute, so the accessibility tree showed a radio named "Black", not checked. All three swatches were reachable, and focus drew a clear 3px outline. Enter and Space both selected the swatch. The arrow keys did nothing, and each swatch was its own Tab stop. The swatches weren't grouped: we found no `radiogroup` in the accessibility tree, so the label "Color" isn't tied to them. Nothing was announced when a colour was chosen, by keyboard or by mouse.

This is the most usable of the four for a keyboard user. The gaps are in how the group is described and announced.

### Variation Swatches for WooCommerce (CartFlows) 1.0.15

The swatches are `<div>` elements with no role and no `tabindex`. The Tab walk skipped them entirely, so there was no way to choose a colour from the keyboard, and so no way to add this product to the cart without a mouse.

With colour swatches, the accessibility tree for the variations table was empty: no swatch names, no state, and the "Color" label was hidden too. When we left the attribute as a plain dropdown, the plugin converted it to text-label swatches. Those exposed the colour names as plain text, but they still weren't focusable. After a mouse click, the plugin showed the chosen name next to the label and in a tooltip, outside any live region.

### WCBoost – Variation Swatches 1.1.6

Each swatch is a list item with `role="button"`, `tabindex="0"`, an `aria-label` with the colour name and `aria-pressed` for the state. That's a valid pattern: after choosing Sky, the accessibility tree showed a button named "Sky" with pressed set to true. All three were reachable. Enter and Space both selected a swatch, and pressing either key again on the selected swatch cleared the selection, which may surprise someone who presses a key twice to be sure. The arrow keys did nothing. The focus outline was 1px, the thinnest in the test. Nothing was announced.

### Variation Swatches for WooCommerce (AovUp) 2.2.10

Like CartFlows, the swatches are `<div>` elements with no role or `tabindex`, and the Tab walk never reached them. The colour names were in the page as text, so a screen reader could read "Black, Sand, Sky" while browsing, but couldn't select any of them or tell which was chosen.

### Cartessia 1.0.0

Each swatch is a `<button role="radio">` inside a `radiogroup` named "Color". Only the selected (or first) swatch is in the Tab order, and the arrow keys move between them and select as they go, as the [WAI-ARIA radio group pattern](https://www.w3.org/WAI/ARIA/apg/patterns/radio/) describes. Each choice was announced in a polite live region: "Black, selected", "Sky, selected", "Sand, selected". Focus drew a 3px outline.

## What axe-core found

None of the five plugins added an axe-core violation to the product page. The violations on every run came from the theme and WooCommerce's sale badge and crossed-out price colours, and they were the same with no swatch plugin active.

Two plugins made it impossible to choose a colour without a mouse, and the automated scan reported nothing for either. A `<div>` with a click handler isn't something axe-core can flag as broken, because it can't know the div was meant to be a control. A keyboard test catches it in seconds.

## What we didn't test

We tested colour swatches on one classic theme with default settings. Some of these plugins have paid versions, other swatch types (image, button) and settings we didn't change. We didn't run a human screen-reader session for this article; the names and states above come from the browser's accessibility tree, which is what screen readers read. Plugins change, so check the version you're running.

If you use one of the plugins that failed the keyboard test, the [10-minute keyboard check](/blog/keyboard-test-woocommerce-product-page/) will confirm it on your own theme, and the plugin's support forum is the place to report it.

## FAQ

**Which WooCommerce swatch plugin is the most accessible?**
In our test, Cartessia 1.0.0 was the only one that grouped the swatches, supported the arrow keys and announced the choice. Of the four most-installed plugins, Variation Swatches for WooCommerce by GetWooPlugins (2.7.0) and WCBoost (1.1.6) could both be used with the keyboard. The CartFlows and AovUp plugins couldn't.

**Why didn't axe-core catch the plugins keyboard users can't use?**
Their swatches are plain `<div>` elements with click handlers. Automated tools can't tell a div that should be a button from one that's just decoration, so the scan passes. Tab through the page to find these problems.

**Is `role="button"` with `aria-pressed` wrong for swatches?**
No. It's a valid pattern and screen readers handle it well. A radio group says more, because it tells the user that the options are mutually exclusive and how many there are.

**Do swatches need to announce the selected colour?**
If choosing a swatch changes the page, for example the price, stock or image, WCAG 4.1.3 Status Messages expects that change to reach assistive technology without moving focus. A short announcement such as "Sky, selected" is one way to do that.

## Sources

- [Radio Group Pattern](https://www.w3.org/WAI/ARIA/apg/patterns/radio/), WAI-ARIA Authoring Practices Guide
- [Button Pattern (toggle buttons)](https://www.w3.org/WAI/ARIA/apg/patterns/button/), WAI-ARIA Authoring Practices Guide
- [Understanding SC 2.1.1 Keyboard](https://www.w3.org/WAI/WCAG22/Understanding/keyboard.html), W3C
- [Understanding SC 4.1.2 Name, Role, Value](https://www.w3.org/WAI/WCAG22/Understanding/name-role-value.html), W3C
- [Understanding SC 4.1.3 Status Messages](https://www.w3.org/WAI/WCAG22/Understanding/status-messages.html), W3C
- [axe-core](https://github.com/dequelabs/axe-core), Deque Systems
- Plugin pages on WordPress.org: [GetWooPlugins](https://wordpress.org/plugins/woo-variation-swatches/), [CartFlows](https://wordpress.org/plugins/variation-swatches-woo/), [WCBoost](https://wordpress.org/plugins/wcboost-variation-swatches/), [AovUp](https://wordpress.org/plugins/variation-swatches-for-woocommerce/)
