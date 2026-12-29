---
title: "Delivery date pickers: native date input vs a custom calendar"
description: The browser's own date field is accessible and free, but it can't skip Sundays or show what's bookable. A custom calendar can, if it's built to the grid pattern. What we measured in both, and how to choose.
pubDate: 2027-01-19
tags: [Delivery date, Accessibility, WooCommerce]
cover: delivery-date-picker-native-vs-custom.webp
---

If you sell flowers, cakes or anything else that's delivered on a chosen day, the shopper has to pick a date before they buy. There are two ways to ask: the browser's built-in `<input type="date">`, or a calendar widget written in JavaScript. Both can be accessible, and both can fail. This article covers what each gives you, what we measured in each, and what to check before you pick one.

## When a calendar is the right tool

The UK government's design system has a useful rule of thumb. It suggests a calendar control only when people need to pick a date in the near future, need to know the day of the week, or need to see dates in relation to each other. A delivery date ticks all three: it's soon, Saturdays and Sundays matter, and the shopper wants to see which days are free. The same guidance warns never to make a calendar that depends on JavaScript as the only way to enter a date. ([GOV.UK Design System, "Dates"](https://design-system.service.gov.uk/patterns/dates/))

So a calendar is reasonable here. The question is how it's built.

## The native date input

`<input type="date">` is a control the browser draws itself. We checked how Microsoft Edge 159 exposes it on 29 December 2026, with a field labelled "Delivery date", a description, and a minimum and maximum date.

What we found:

- **It's well described.** The accessibility tree showed a date group named "Delivery date" with the description attached, three spin buttons for month, day and year, and a "Show date picker" button.
- **It takes two Tab stops** in Edge: one for the typed date and one for the picker button.
- **You can type the date.** That's the fastest route for keyboard and screen-reader users, and it works without JavaScript.
- **The order of the fields follows the browser's language, not your page's.** Our Edge was set to US English. Even with the page marked as British English (`lang="en-GB"`), the fields were month/day/year, and typing 08012027 produced 1 August 2027. A British shopper who means 8 January would get the wrong day unless they read the field carefully.
- **It can't skip particular days.** The input supports a minimum, a maximum and a step, nothing else. A Sunday inside the allowed range was accepted as valid, so if you don't deliver on Sundays, you have to reject it after the fact. A date after the maximum was correctly flagged as out of range.
- **It looks different in every browser,** and you can't style the popup calendar. [MDN](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/input/date) notes that the date picker's appearance varies by browser and operating system.

For a delivery date, the missing "skip Sundays and blocked days" feature is the main problem. The shopper only finds out after choosing.

## A custom calendar

A JavaScript calendar can show only bookable days, mark the rest as unavailable and explain why. To do that accessibly, it needs to follow a known pattern. The WAI-ARIA Authoring Practices include a [date picker dialog example](https://www.w3.org/WAI/ARIA/apg/patterns/dialog-modal/examples/datepicker-dialog/) built as a grid: arrow keys move by day and week, Page Up and Page Down change the month, each date has a full name ("Friday, 8 January 2027"), and Escape closes the calendar and returns focus to the button that opened it.

We tested two custom calendars against that pattern, using the same script for both.

### Order Delivery Date for WooCommerce (Tyche Softwares) 5.0.1

This is the most-installed delivery date plugin we found on WordPress.org (9,000+ active installs on the test date). It adds a delivery date field to the checkout. Our test store uses WooCommerce's block checkout, so we added the plugin's Delivery Date block to the checkout page, turned on delivery dates, switched off Sundays and left everything else on its defaults.

- **The field has a name.** It's a text input with `aria-label="Delivery Date"` and a visible label. Its `aria-describedby` was set to the text "Delivery Date" rather than to the ID of an element, so the reference doesn't point anywhere.
- **The date was filled in for us.** With the default settings, the field already held the first available date (29 December 2026, the day we tested).
- **Focus went straight into the calendar.** When Tab reached the field, the jQuery UI calendar opened and focus moved to today's date inside it. From there, Tab cycled through four controls only: the highlighted date, previous month, next month and Close. In 260 presses of Tab, focus never left the calendar. Escape closed it.
- **Only one date was a Tab stop.** Two other dates in December were available, but they weren't in the Tab order. We didn't test whether the arrow keys move between dates in this calendar.
- **Available dates are named; unavailable ones aren't.** The bookable dates were exposed as buttons with names such as "29 December 2026 Tuesday". The unavailable dates were plain numbers, so a screen reader reads "5", "6", "7" with no indication that they can't be chosen.
- **It opened on a month with almost nothing left.** Because we tested on 29 December, the calendar showed December with three bookable dates. That's a common problem, and Cartessia 1.0.0 has a version of it too (see below).

### Cartessia Delivery Date Picker 1.0.0

Cartessia's calendar is a product-page block, not a checkout field. We tested it on a page holding the block for a simple product, with Sundays and a two-day lead time blocked.

- **The trigger is a button** named "Choose a delivery date" with `aria-expanded`.
- **Enter opened the calendar** and moved focus to a date in the grid. The month was announced ("January 2027") in a polite live region.
- **The arrow keys moved between days,** and Enter chose one. The chosen date was announced, "Selected delivery date: Friday, 8 January 2027", the calendar closed and focus returned to the button.
- **Every date has a full name, and unavailable dates say so:** "Sunday, 3 January 2027 — This date is not available." They're marked as disabled in the grid.
- **Without JavaScript,** the block falls back to a native date input, so the GOV.UK rule about not relying on JavaScript alone is met.

What counts against it: in 1.0.0, the calendar opens on the current month even when nearly every date in it is unavailable, so late in a month a shopper can land on a page of struck-out days and have to press Next. That's fixed for the next release, but it's how 1.0.0 behaves. The picker also adds its own Add to cart button; on a product that also uses Cartessia's customizer, you'd get two.

axe-core 4.14.1 reported no violations for either calendar while it was open. As in our other tests, the most important differences (where focus goes, whether disabled dates are announced) only showed up with the keyboard and the accessibility tree.

## Which should you use?

- **Use the native input** if any date in a range is fine and you mainly need a minimum and maximum, such as "deliver within the next 30 days". Label it, describe the format, and validate on the server.
- **Use a custom calendar** if you need to block weekdays, holidays or fully booked days and want the shopper to see that before choosing. Check that it follows the grid pattern: arrow keys, full date names, unavailable dates announced as unavailable, Escape to close, and focus back on the button afterwards.
- **Either way,** enforce the rules on the server. A calendar that hides Sundays doesn't stop a Sunday being submitted.

## FAQ

**Is `<input type="date">` accessible?**
In current browsers, broadly yes. It has a name, it can be typed into, and it works with screen readers. Its weaknesses for a shop are that it can't block specific days and that the order of day and month follows the browser's language, which can surprise shoppers.

**What makes a calendar date picker accessible?**
It should open from a labelled button, let the user move between days with the arrow keys, give every date a full name, mark unavailable dates as unavailable, close with Escape and return focus to the button. The W3C's date picker dialog example shows the full pattern.

**Can a keyboard trap in a date picker fail WCAG?**
WCAG 2.1.2 No Keyboard Trap allows focus to stay inside a component if the user can leave it with standard keys such as Escape, or is told how. A calendar that loops Tab inside itself but closes on Escape doesn't fail that criterion, but it's still slow for keyboard users if Tab is the only way they know to move on.

**Should the delivery date be on the product page or at checkout?**
It depends on what you sell. If the date affects price or availability for one product, the product page lets the shopper decide before adding it. If one date applies to the whole order, checkout is simpler. Cartessia's picker is per product; Tyche's free plugin works at checkout.

## Sources

- [Dates pattern](https://design-system.service.gov.uk/patterns/dates/), GOV.UK Design System
- [Date Picker Dialog Example](https://www.w3.org/WAI/ARIA/apg/patterns/dialog-modal/examples/datepicker-dialog/), WAI-ARIA Authoring Practices Guide
- [`<input type="date">`](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/input/date), MDN
- [Understanding SC 2.1.2 No Keyboard Trap](https://www.w3.org/WAI/WCAG22/Understanding/no-keyboard-trap.html), W3C
- [Understanding SC 4.1.3 Status Messages](https://www.w3.org/WAI/WCAG22/Understanding/status-messages.html), W3C
- [Order Delivery Date for WooCommerce](https://wordpress.org/plugins/order-delivery-date-for-woocommerce/), WordPress.org
