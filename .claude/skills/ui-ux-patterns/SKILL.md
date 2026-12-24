---
name: ui-ux-patterns
description: Use when building, reshaping or reviewing a screen, page, form, table or empty state in templates, to get the layout and interaction right the first time. Covers page anatomy, detail headers, cards, forms, loading/empty/error states, tables and pagination, destructive actions and closed lists. Triggers on "new screen", "new page", "layout", "form design", "empty state", "UX review".
---

# UI / UX Patterns

How a screen is structured so it reads like the rest of the application. These are principles, independent of any component library, stylesheet or icon set; the markup that implements them is covered by `.claude/skills/guidelines/template-patterns/SKILL.md`. This file is about what the person sees and touches.

## 1. Page anatomy

- One page title, one purpose. The title says where the person is.
- The page template stays thin: it composes a few fragments rather than holding every detail.
- Use the full available width and let inner layout (columns, grids) manage it; do not cap the whole page to a narrow strip. Limit width only for a single short field that would stretch absurdly.
- Keep a consistent vertical rhythm: larger gaps between blocks, smaller gaps inside a block, the smallest between fields.

## 2. Detail screen header

The first thing on a detail screen, before any content block:

1. A way back to the list, visibly a link or button.
2. An identity row: the name or title of the record with its status next to it.
3. A meta row below: secondary facts (identifiers, dates, owner), visually quieter.
4. Actions grouped together on one side, not stacked one per line under the title. Mark them by weight: navigation neutral, risky but reversible cautionary, destructive clearly dangerous, the positive next step emphasised.

## 3. Cards

- Every section of a screen is a titled block with an optional short description. No headings floating loose over the background.
- A block's state (enabled, count, ready) is a small status tag in its header, not a line of tags in its body.
- With several blocks, use a main column plus a narrower side column: wide content (tables, maps) in the main one, short facts and single figures in the side one.
- A checklist (readiness, requirements) is a set of items each marked done or pending, plus one summary tag.
- A key figure is shown large and aligned, with its label small.

## 4. Forms

- Every field has a visible label and, when needed, a short help text.
- Group related fields under a short heading; separate groups visibly. Use two columns on wide screens for short fields, one for long ones.
- The submit button sits at the bottom, on the right, in a footer row. It is never full width and never floats in the middle of the form. A note that explains the form can sit on the left of that same row.
- Dialogs close consistently: cancel at one edge, the confirming action at the opposite edge, in the same places every time. A third, destructive action sits apart from both.
- Errors: a field's error is shown next to that field; an error or confirmation about the whole form is shown above the fields.
- Identifiers and codes are shown in a fixed-width style.

### Closed lists over free text

Free text is the last resort. If the valid values are a known set, the person picks them.

| Values | Control |
|---|---|
| One of a few | A single choice (select or radio group) |
| Several of a list | A multiple choice; searchable only past about 15 items |
| Several of two to four named options | A checkbox group |
| A yes/no that takes effect | A toggle |
| Dates and times | A date or time control, not free text |

- The list lives once, in one place the screen and its validation both read, so they cannot drift.
- Labels are translated, human words; show the raw code beside the name only when the person will meet it elsewhere.
- A stored value that is no longer in the list must still show and survive a save.
- Free text is right only for genuinely open values: names, references, notes, URLs.

## 5. States: loading, empty, error, not found

No list, table or block is ever blank, and no empty state is a bare line of grey text. Every collection has four states:

- **Loading**: an explicit loading indicator, or keep the form out until real values arrive (a form full of defaults invites saving over stored data).
- **Empty**: an icon or illustration, a title that says what is missing, a description of what fills it, and, when the viewer can fix it, the one action that does so (not repeated in the block header).
- **Error**: a clearly marked message saying what failed and what to do next.
- **Not found**: a message with a way back.

Each state is decided from one view state rather than a chain of dependent conditions, so every branch reads on its own.

## 6. Tables and pagination

- The identifying column goes first (reference, name), then dates, then the rest.
- A person cell shows the name prominently with the secondary detail (email) quieter beneath.
- Statuses are small tags with consistent colours; row actions are compact and consistent.
- The block header may show the count.
- On a narrow screen the table scrolls inside its own wrapper; the page itself never scrolls horizontally.
- **Search comes first and stays in sight.** Up to three filters sit beside it; beyond that, fold them behind one "Filters" control that shows how many are active. Selects and dates apply at once.
- **Pagination controls appear only when there is more than one page.** Never show "page 1 of 1".

## 7. Destructive actions

- Anything that deletes or cannot be undone asks for confirmation that names the thing being affected.
- Destructive buttons look different from the rest and are never the default action nor next to the primary action without separation.
- Reversible actions (archive, deactivate) are preferred over deletion when the data has history.

## 8. Status colours and words

- One colour per meaning, everywhere: success for done and active, caution for pending and incomplete, danger for failed and expired, neutral for off and informational.
- Never show an internal value (`pending_review`, a gateway code) to a person: translate it, and fall back to the raw value only for one the catalog does not know.
- Use the application's colour tokens for text and surfaces; no ad hoc values.

## 9. Responsive and accessibility

- Check at a phone width: one column, no horizontal page scroll, header actions wrap.
- Every control has a label; icon-only buttons have an accessible name; decorative icons are hidden from assistive technology.
- Exactly one top-level heading per screen; blocks are named regions.
- Meaning is never carried by colour alone.

## Before calling a screen done

- [ ] Detail header follows section 2; actions grouped and weighted.
- [ ] Every section is a titled block; wide content is in the main column.
- [ ] No free-text field for a value with a known set.
- [ ] Every list and table has loading, empty and error states.
- [ ] Submit buttons bottom-right, never full width.
- [ ] Destructive actions confirm and name their target.
- [ ] Pagination only with more than one page.
- [ ] No raw internal value shown to a person; every string translated.
- [ ] Checked at desktop and phone widths, light and dark.
