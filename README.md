# Mega Menu suggestions through AI Models

This optional module connects the Mega Menu suggestion provider pool to the
AI Models writing feature `mega_menu_suggestions`. It supplies proposals only.
A person must review and accept a change before it enters a draft. Publishing
is a separate action.

## Availability and limits

AI Models must have a working writing connection and the feature must be on.
The local availability check includes provider health, daily limits and budget
pauses. It sends nothing. Settings can show the model explicitly selected for
this feature. When the connection selects the model, its name is unknown here.

The bridge requires AI Models 1.0.2 or later in the 1.x series.

**Monthly Budget**, under **Suggestions** in the Mega Menu settings
(`hryvinskyi_mega_menu/suggestions/monthly_budget`, default scope), is what
the menu may spend in a calendar month, in US dollars. The month starts at
midnight UTC on the first day. The bridge listens to the calls AI Models
records and adds up those of `mega_menu_suggestions` in the table
`hryvinskyi_mega_menu_llm_month`. Once the budget is spent, nothing more is
asked until the next month. An empty budget leaves only the shared budget of
AI Models, which always applies as well. A call without a known price is
counted and shown beside the sum, never as zero. Settings and Suggestions show
these figures. Spending from before the module was installed is not in them.

Generation also requires **Use AI Models** in Mega Menu, which is on until
somebody turns it off, and a schedule of nightly or on request. The feature starts with a limit of 20 attempts per UTC
day. AI Models applies the merchant's limits and pricing policy. One request
asks for at most 800 output tokens. A failed or invalid reply contributes no
changes and does not trigger a retry in this module.

The provider reports whether its latest proposal attempt sent a request.
An answer with no changes and a failed request both count when AI Models
reports a request. A skipped offer or a local refusal clears the previous
attempt flag. Reading status leaves the flag unchanged.

## What leaves the shop

Keep personal information and secrets out of menu and category labels.
A request contains a supported locale, the language asked for, its purpose,
selected labels, category IDs and aggregate product, search and click counts.
It also carries up to 40 search terms of the last 30 days with their number of
searches, and up to 24 clicked titles. Search terms are what visitors typed:
the request marks them as data, and an answer can only use them as described
below. A text with an `@` or five digits in a row is never
kept by Mega Menu, and one searched fewer than five times is not passed on.
Menu keys stay local. The request has no customer, order or product records.

What a request may name is the text AI Models shows for the feature, so a
merchant reads it before the feature is switched on.

A starter uses at most 24 categories. Other requests include up to 12 titles
and four complete panels covering at most 40 categories in total. Translation
and wording permissions determine which labels are eligible. The response
may regroup one panel and must preserve every category in it exactly once.
A starter may select a subset. Neither can introduce new category IDs.
All labels must be plain text of at most 120 characters.
