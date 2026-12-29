---
title: Why an accessibility overlay won't protect your store
description: In 2025, 1,416 US companies using accessibility widgets were sued anyway. What overlays actually do, why disabled users and regulators reject them, and what works instead.
pubDate: 2026-12-28
tags: [Overlays, ADA, Compliance]
cover: accessibility-overlays-wont-protect-your-store.webp
---

An accessibility overlay is a script you add to your site that puts a toolbar or floating button on every page. It usually offers text resizing, contrast modes and "profiles" for different disabilities, and it often promises that your site is now compliant.

The numbers say otherwise. In 2025, 1,416 companies that used these widgets were sued over web accessibility in the US, up from 1,023 the year before.

## What the regulators said

In January 2025 the US Federal Trade Commission announced a settlement with accessiBe, one of the largest overlay vendors, over claims that its accessWidget could make any website WCAG-compliant. The FTC alleged the product did not do that. The final order, approved in April 2025, required the company to pay $1 million and bars it from claiming its automated product can make a site compliant without evidence to back it up.

That doesn't mean every overlay is a scam. It means the promise "add one line of code and you're compliant" didn't survive scrutiny.

## Why overlays don't fix the problem

**They work on top of broken markup.** If a button is a `<div>` with no name, a script can try to guess a label and patch it at runtime. Sometimes it guesses wrong, and it has to redo the guesswork on every page load. The underlying page is still broken for anyone the script misses.

**They get in the way of the tools disabled people already use.** Screen-reader users have their own software, settings and shortcuts. Many find that overlays add noise, change keyboard behaviour or announce things twice. That's a large part of why hundreds of accessibility practitioners signed the [Overlay Fact Sheet](https://overlayfactsheet.com/) asking site owners not to use them.

**They don't reach the places that matter most.** Checkout flows, payment iframes and third-party widgets often sit outside what an overlay can reliably change, and those are exactly where a customer gets blocked from buying.

**They don't change your legal position.** A lawsuit is about whether a disabled customer could use your store. A toolbar that's present but doesn't fix the barrier is no defence, and the filing numbers above show plaintiffs know that.

## What works instead

The approach is less exciting than a one-line install, but it holds up:

1. **Start with components that are built correctly.** Swatches that are real radio buttons, dialogs that manage focus, form fields with labels. It's far cheaper to choose accessible parts than to patch inaccessible ones.
2. **Test the purchase journey by keyboard and with a screen reader**, not only with an automated scan.
3. **Fix problems where they come from:** your theme, your plugins and your content.
4. **Write down what you've done** in an accessibility statement, including what's still on your list.

That's the reason Cartessia has no widget and no toggle. Its product blocks render accessible markup in the first place, so there's nothing to overlay. You can [try them in the live preview](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/rayetun/cartessia/main/.wordpress-org/blueprints/blueprint.json) with your keyboard.

## Sources

- [FTC approves final order requiring accessiBe to pay $1 million](https://www.ftc.gov/news-events/news/press-releases/2025/04/ftc-approves-final-order-requiring-accessibe-pay-1-million), Federal Trade Commission
- [ADA web lawsuit trends for 2026](https://blog.usablenet.com/ada-web-lawsuit-trends-2026), UsableNet
- [FTC catches up to accessiBe](https://adrianroselli.com/2025/01/ftc-catches-up-to-accessibe.html), Adrian Roselli
