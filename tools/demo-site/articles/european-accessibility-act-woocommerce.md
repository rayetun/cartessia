---
title: What the European Accessibility Act means for WooCommerce stores
description: The EAA has applied to online stores since 28 June 2025, including stores outside the EU that sell to EU customers. Who it covers, what it asks for, and where to start.
pubDate: 2026-12-21
tags: [EAA, Compliance, WooCommerce]
cover: european-accessibility-act-woocommerce.webp
---

Since 28 June 2025, the European Accessibility Act has applied to e-commerce across the EU. If your WooCommerce store sells to people in an EU country, it probably applies to you, even if your business is based somewhere else.

This article covers who the Act reaches, what standard it points to, and how to start checking a WooCommerce store. It isn't legal advice. Each member state wrote the Act into its own national law, so check the rules for the countries you sell into.

## Who it covers

The Act covers services sold to consumers in the EU, and online shopping is one of them. Where the business is registered doesn't matter. A US or UK store that takes orders from Germany or France is in scope.

The main exemption is for microenterprises: businesses with fewer than 10 employees **and** annual turnover or balance sheet under €2 million. Both conditions have to hold. A three-person shop with €3 million in sales is not exempt.

## What it asks for

The Act describes requirements in general terms. In practice, compliance is shown against the European standard EN 301 549, which incorporates WCAG 2.1 Level AA. WCAG 2.2 adds a few criteria on top, including minimum target sizes and visible focus that isn't hidden. Aiming at 2.2 now saves a second round of work later.

You're also expected to publish information explaining how your store meets the requirements, usually as an accessibility statement.

## How it's being enforced

Enforcement is national, and it has started unevenly:

- French regulators sent formal notices to large retailers in July 2025.
- Sweden began market surveillance in October 2025.
- The first lawsuits under the Act were filed in France in November 2025.

Penalties vary by country. Several reports put typical ceilings between €10,000 and €100,000 per infringement, with some countries going much higher; Italy can fine up to 5% of annual turnover. Those figures come from compliance vendors rather than the statutes, so confirm them for your markets.

## Where WooCommerce stores usually fall short

The checkout and product pages carry the most risk, because that's where a customer can be blocked from buying. Common problems:

- **Swatches with no names.** A row of coloured circles with no text alternative is unreadable to a screen reader.
- **Popups and drawers that mishandle focus.** Quick-view modals, mini-carts and cookie banners that don't move focus in, or don't return it when they close.
- **Unlabelled form fields.** Coupon boxes, quantity inputs and checkout fields that rely on placeholder text.
- **Silent updates.** Prices, totals and stock messages that change on screen without being announced.
- **Low contrast and tiny targets.** Pale grey text, and icon buttons too small to hit reliably.

## Where to start

1. **Walk the main journey by keyboard.** Home, category, product, cart, checkout, account. If you can't finish a purchase with Tab, Enter and the arrow keys alone, start there.
2. **Run an automated scan** such as axe-core on each of those pages. It finds the mechanical problems quickly, though it catches only part of what matters.
3. **Try a screen reader.** NVDA is free on Windows, and VoiceOver is built into macOS and iOS. Ten minutes of listening to your own product page is usually eye-opening.
4. **Fix the source, not the surface.** Replace components that fail with ones that pass, rather than covering them with an overlay widget. More on why in [our article on overlays](/blog/accessibility-overlays-wont-protect-your-store/).
5. **Publish an accessibility statement** that says what you've tested, what you know isn't fixed yet, and how customers can contact you.

Cartessia exists to take care of the product-page pieces: swatches, quick view, customization, delivery dates and the wishlist, all built to WCAG 2.2 AA. Your theme and the rest of your plugins still need the same scrutiny.

## Sources

- [The European Accessibility Act for ecommerce](https://www.siteimprove.com/blog/european-accessibility-act-e-commerce/), Siteimprove
- [European Accessibility Act requirements and penalties](https://www.levelaccess.com/compliance-overview/european-accessibility-act-eaa/), Level Access
