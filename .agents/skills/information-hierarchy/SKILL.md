---
name: information-hierarchy
description: "Ranks every action primary / secondary / tertiary and enforces scanning patterns, density limits, and overlay selection before layout is drawn."
triggers:
  explicit: ["use information-hierarchy", "/ux-design"]
  implicit: ["design a screen", "lay this out", "build a table", "structure this page", "organize the actions"]
---

# Purpose

A schema-shaped interface treats every field and every action as equally important,
because the database made no such distinction. The result is a 12-column table with
Edit and Delete at identical weight on every row, a search control hidden inside a
"Filter" dropdown, and no focal point anywhere.

Hierarchy is the decision about **what the user sees first and what they skip**. This
skill forces that decision explicitly: every action gets a rank, every screen gets a
scanning pattern, every table gets a density budget, and every overlay gets chosen
by whether it blocks.

It requires a locked brief from `intent-discovery`. Without one, the primary action
is a guess.

# Reasoning Protocol

## Step 1 — Rank every action

Three ranks, no more. A fourth rank is a sign the list was never prioritised.

| Rank | Definition | Visual weight | Budget |
|---|---|---|---|
| **Primary** | The one task from the brief | Highest: filled surface, accent colour, largest, most whitespace around it | **exactly one per screen** |
| **Secondary** | Supporting actions that serve the primary | Medium: bordered or ghost surface, neutral colour | a handful, grouped near the primary |
| **Tertiary** | Rare or destructive actions | Lowest: text-only, overflow menu, or a danger zone | everything else |

Rules of the rank:

- One primary per screen. Two primaries means no primary.
- Destructive actions are always tertiary in weight, regardless of how often they are
  used. Frequency does not buy prominence for a dangerous action.
- The primary action gets more padding than everything else. Whitespace is a signal,
  not filler.

## Step 2 — Apply the five hierarchy levers

No single lever carries a layout. They stack to make one clear focal point.

| Lever | Rule |
|---|---|
| **Size** | The primary element is roughly **2× body text size**, so the eye lands there first |
| **Colour** | Keep the interface neutral and reserve **one accent** for the single most important action. Colour is currency — a rainbow flattens everything into noise |
| **Contrast** | Separate roles: bold heading against muted body copy; filled primary against ghost secondary |
| **Whitespace** | Give the hero element breathing room, keep secondary items compact. Intentional spacing reads as importance |
| **Weight** | Build reading order without changing size: heavy (~800) for headings, regular (~400) for body, light (~300) for captions |

Never lean on size alone. Never cram everything at equal emphasis.

## Step 3 — Choose the scanning pattern

| Screen type | Pattern | Consequence |
|---|---|---|
| Data-heavy (table, list, dashboard, admin) | **F-pattern** | Users scan the top row fully, then down the left edge, then partway across each row. Put identity and status on the left; put the primary action top-left or top-right on the first horizontal bar; never bury a critical control mid-row-right |
| Landing / marketing / narrative | **Z-pattern** | Eye travels top-left → top-right → diagonally down → bottom-right. Logo/nav on the top bar, value proposition on the diagonal, primary CTA at the terminal bottom-right point |

Placing the primary CTA where the scan does not go is the most common hierarchy
failure on landing pages.

## Step 4 — Control density

Density is a budget, not a preference.

- **No more than 5 columns in a table without written justification.** Beyond five,
  scanning breaks and horizontal scroll appears. Justification must name the columns
  and the task that needs them.
- Choose columns from the brief's task, not from the schema. An identity column, a
  status column, the one or two fields the task turns on, and an actions column.
- Expose **density as a token**, not a guess: one control switching row heights
  (e.g. 36 / 48 / 60px) gives a predictable rhythm. Zebra stripes help at comfortable
  spacing; collapse to a single hairline as rows compact.
- Group by proximity before reaching for borders: close = related, far = separate.
  Spacing alone groups a UI.

## Step 5 — Table mechanics that are hierarchy, not decoration

- **Sort is tri-state**: ascending → descending → back to natural order. A binary flip
  loses the original sequence forever.
- **Right-align numeric columns with tabular figures** so digits sit on one grid.
  Proportional, left-aligned numbers jitter and cannot be compared at a glance.
- **Freeze what you navigate by**: sticky header on vertical scroll, frozen first
  column on horizontal scroll, each with a subtle shadow so labels never scroll away.
- **Whole-row selection target** — full tint, accent left bar, and the checkbox —
  rather than a tiny checkbox-only hit area.
- **Select-all is tri-state**: empty → indeterminate (dash) → checked, so bulk
  selection reads at a glance.

## Step 6 — Search and filtering placement

If the brief's primary task is finding a record, **search is the primary action on the
page**, not a control tucked into a "Filter" dropdown.

- Placeholder copy is onboarding: "Search by name, SKU, or brand", never bare "Search".
- Surface recent searches on focus so a returning user refills the bar in one tap.
- Rank autocomplete by popularity/clicks, not alphabet, and tag each suggestion with a
  category badge. Three sharp results beat ten noisy ones.
- Keyboard-driven throughout: arrows move, Enter selects, Escape closes, focus ring
  visible at every step.
- Zero results is never a dead end — offer popular searches, category jumps, or
  alternate spellings.

## Step 7 — Choose overlays by whether they block

Start with one question: **does it block the user?** If yes, modal. If no, choose by
context.

| Overlay | Blocking | Use |
|---|---|---|
| **Modal** | Yes, full scrim | A single critical or destructive decision that must be answered first |
| **Bottom sheet** | No | Mobile-first default; slides up, drag handle, snap points, keeps context visible behind |
| **Drawer** | No | Edge-anchored navigation panel; dims only what it covers, app stays alive behind |
| **Popover** | No | Anchored to its trigger, small and contextual (~200px); lightweight menus and quick actions |

Match weight to intent. Reaching for a modal when a popover would do adds friction to
routine actions. Never bury navigation in a blocking overlay — use an edge drawer.

# Rules

**H1.** Exactly one primary action per screen. A spec naming two is rejected until
one is demoted.

**H2.** Every action in the spec carries an explicit rank. Unranked actions are
assumed tertiary and flagged.

**H3.** Tables exceed 5 columns only with written justification naming each extra
column and the task it serves.

**H4.** Columns are selected from the brief's task, never emitted from the schema.

**H5.** Data-heavy screens follow the F-pattern; landing pages follow the Z-pattern.
The spec states which, and where the primary action sits on that path.

**H6.** One accent colour for one action. Additional coloured emphasis requires
justification.

**H7.** The primary element is ~2× body size and carries the most surrounding
whitespace on the screen.

**H8.** Destructive actions are tertiary in weight regardless of frequency, and are
placed away from the position where confirm usually sits.

**H9.** Numeric table columns are right-aligned with tabular figures.

**H10.** Sort controls are tri-state. Binary sort is a defect.

**H11.** Modals are used only for blocking decisions; non-blocking contexts use sheet,
drawer, or popover.

**H12.** Density is token-driven, not per-screen improvisation.

# Output Format

```
## Hierarchy — [screen name]

Scanning pattern: [F | Z] — because [screen type]
Primary action:   [action] — placed at [position on the scan path]

### Action ranks
Primary:   [one]
Secondary: [list]
Tertiary:  [list — incl. destructive, with placement]

### Density
Columns: [n] — [list] (justification if >5: [reason])
Row height token: [compact/comfortable/spacious or px values]
Numeric columns right-aligned: [list]

### Overlays
[trigger] → [modal | sheet | drawer | popover] — blocking? [yes/no]

### Levers applied
Size:      [what is 2× body]
Colour:    [the one accent, and the one action it marks]
Contrast:  [heading vs body / filled vs ghost]
Whitespace:[where the extra padding goes]
Weight:    [800 / 400 / 300 assignments]
```

# Examples

## Example 1 — Admin user table

**Before:**

12 columns emitted from the `users` table: id, name, email, role, status, created_at,
updated_at, last_login, plan, mfa_enabled, team, actions. Edit and Delete side by side
as equal-weight text buttons on every row. A "Filter" dropdown containing search. Status
rendered as green text.

**After:**

```
## Hierarchy — Users admin

Scanning pattern: F — data-heavy admin table
Primary action:   Search users — top of the content area, leftmost, above the
                  table, so it sits on the first horizontal bar of the F.

### Action ranks
Primary:   Search users
Secondary: Invite user (filled accent, top-right of the table header bar)
Tertiary:  Edit (row-level, ghost icon button)
           Reset password (overflow menu per row)
           Change role (overflow menu per row)
           Delete user (overflow menu per row, destructive tone, last item —
                        never beside Edit, never in the confirm position)

### Density
Columns: 5 — identity (avatar + name + email stacked), status, last seen, plan, actions
  Dropped from schema: id, created_at, updated_at, mfa_enabled, team, role.
  Justification: none needed at 5. Dropped fields are available on the user detail
  page, which the identity cell links to — the task is "find a user and act", not
  "read every field".
Row height token: comfortable 48px (compact 36 / spacious 60 exposed as a control)
Numeric columns right-aligned: none (last seen is relative time, left-aligned)

### Overlays
Row overflow menu → popover, anchored to trigger, ~200px — blocking? no
Delete confirm → modal — blocking? yes (destructive decision)

### Levers applied
Size:      Page title 2× body; search field is the largest control on the page
Colour:    Single accent on "Invite user". Status uses neutral-tinted pills, not
           raw green/red text — icon + label carries meaning, colour reinforces it
Contrast:  Filled "Invite user" vs ghost row actions
Whitespace:Extra vertical padding around the search + invite bar to separate it
           from the table
Weight:    800 page title, 600 column headers, 400 cell text, 300 relative
           timestamps
```

## Example 2 — Landing page

**Before:** headline, three feature cards at equal weight, CTA repeated in the nav,
mid-page, and at the bottom, all identically styled.

**After:**

```
## Hierarchy — Pricing landing

Scanning pattern: Z — marketing/narrative page
Primary action:   Start free trial — at the Z's terminal point, bottom-right of
                  the closing section, and repeated in the nav bar (top-right, the
                  Z's first turn). Two placements, one visual treatment, still one
                  primary action.

### Action ranks
Primary:   Start free trial
Secondary: View pricing details (ghost, on the diagonal)
Tertiary:  Sign in (text link, top-right beside nav), footer links

### Density
Columns: n/a — 3-card feature row on a 12-column grid. The recommended plan is
  isolated (single accent, slight scale-up) so one card wins rather than three
  identical options competing.

### Levers applied
Size:      Headline at ~2× body; hero CTA largest button on the page
Colour:    Neutral surfaces, one accent reserved for the trial CTA and the
           recommended plan only
Contrast:  Bold headline against muted subcopy
Whitespace:Hero section carries roughly double the vertical padding of feature
           sections — the extra space is what marks it as the entry point
Weight:    800 headline, 400 body, 300 legal/footer
```
