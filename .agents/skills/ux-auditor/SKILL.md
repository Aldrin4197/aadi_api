---
name: ux-auditor
description: "Takes a file path, URL, or screen description and returns a severity-ranked list of specific, shippable UX fixes — never vague advice."
triggers:
  explicit: ["use ux-auditor", "/ux-audit", "/ux-review"]
  implicit: ["audit this screen", "review the UX", "what's wrong with this UI", "is this usable"]
---

# Purpose

Most UX feedback is unusable: "improve the destructive action handling" tells a
developer nothing about which line to change. This skill produces findings that name
an exact element and an exact fix, ranked by how much they cost the user.

It is the enforcement half of the plugin. Where `intent-discovery`,
`information-hierarchy`, and `state-completeness` shape a screen before it exists,
`ux-auditor` grades one that already does — including one the agent just wrote.

# Reasoning Protocol

## Step 1 — Identify the screen type

Classify before critiquing. The type determines which checks dominate.

| Type | Signature | Priority checks |
|---|---|---|
| **Form** | Inputs, submit | Field states, validation timing, labels, error recovery |
| **Dashboard** | Aggregates, charts, many regions | Hierarchy, density, partial states, scan path |
| **Landing** | Narrative, CTA-driven | Z-pattern, one primary CTA, contrast |
| **Detail** | One record, many fields | Grouping, tertiary action placement, edit affordance |
| **Flow** | Multi-step | Progress, back behaviour, per-step validation, abandonment |
| **List/table** | Rows of records | Column count, sort, selection, row actions |

If the type is ambiguous, say so and audit for the most conservative case.

## Step 2 — Run the six checks in order

### Check 1 — Data-loss risk

Look for any action that destroys, overwrites, or charges, and trace how many clicks
reach it.

- Destructive action reachable in one click → **Critical**
- Destructive action beside a frequent action at equal weight → **Critical**
- Generic "Are you sure?" with Yes/No instead of named verbs → **Major**
- Hard delete with no undo and no recovery window → **Major**
- Destructive button occupying the confirm position → **Major**
- Red used for non-destructive actions, diluting the destructive signal → **Minor**

### Check 2 — Accessibility

- Control not reachable by keyboard, or dropped from tab order → **Critical**
- Meaning carried by colour alone (status as green text, error as red border only) →
  **Critical**. Roughly 8% of users cannot perceive the distinction.
- Missing focus indicator, or focus ring under 3:1 contrast → **Critical**
- Disabled control used to signal a validation problem (unreachable, unannounced,
  tooltip cannot fire) → **Major**
- Image/icon-only control without an accessible name → **Major**
- Loading state that does not report `aria-busy` → **Minor**

### Check 3 — Mobile

- Layout unusable below ~375px, horizontal scroll on the whole page → **Critical**
- Interaction that depends on hover with no touch equivalent → **Critical**
- Tap target under ~44px → **Major**
- Toast or overlay positioned over the thumb's reach zone on mobile → **Minor**

### Check 4 — Missing states

Walk all six: loading, empty, partial, error, success, offline. Each absent one is a
finding.

- No error state at all → **Critical** if the action is destructive or paid; else
  **Major**
- No loading state, first paint blank → **Major**
- Empty state with no CTA ("No results." alone) → **Major**
- One generic empty screen reused for first-run / no-results / error / filtered-out →
  **Major**
- No offline handling on a networked screen → **Major**
- Partial render not handled (one failed widget blanks the page) → **Major**
- Spinner used for a known-shape load over ~300ms, or for an open-ended full-page
  load → **Minor**
- Loading indicator flashed for a sub-300ms response → **Minor**

### Check 5 — Hierarchy

- Two or more visually-equal primary actions on one screen → **Major**
- The primary action from the brief is not the most prominent element → **Major**
- Table over 5 columns without justification → **Major**
- Search buried in a filter dropdown when finding a record is the task → **Major**
- No focal point; everything at equal emphasis → **Major**
- Numeric column left-aligned or using proportional figures → **Minor**
- Binary sort with no return to natural order → **Minor**
- Non-sticky header on a long table → **Minor**

### Check 6 — Affordance and copy

- Clickable element with no affordance (bare text acting as a button) → **Major**
- Primary action rendered as a ghost button → **Major**
- Link without underline or equivalent persistent treatment → **Minor**
- Error with no recovery path, only "OK" / "Close" → **Major**
- Raw code surfaced as copy ("Error 500", "Result set empty") → **Major**
- Toast used for an error → **Major**
- More than 3 toasts stackable, or toast auto-dismissing a critical error → **Major**
- Placeholder used as the only label → **Major**
- Validation firing on keydown, mid-typing → **Major**
- Bare "Search" placeholder with no hint at what is searchable → **Minor**
- Zero-results screen with no recovery suggestions → **Minor**
- Modal used for a non-blocking action → **Minor**
- Modals able to stack → **Major**
- Spacing, density, or copy polish with no functional cost → **Minor**

## Step 3 — Rank and write

Severity definitions:

- **Critical** — data-loss risk, inaccessible to keyboard or screen reader, or broken
  on mobile. Ships a real failure to a real user.
- **Major** — a missing state, wrong hierarchy, or an affordance failure. The screen
  works but costs the user time, confidence, or trust.
- **Minor** — spacing, copy, density. Worth fixing, not worth blocking on.

Sort Critical first, then Major, then Minor. Within a severity, order by how many
users hit it.

# Rules

**A1.** Every finding names the exact element (selector, label, line, or region) and
the exact fix. "Improve destructive action handling" is a rejected output. "Move the
row-level Delete into the overflow menu and require typed confirmation" is a finding.

**A2.** Never output vague advice. If a finding cannot be made specific, it is not
ready — go back and look at the element again.

**A3.** Minimum three findings per audit. If a screen genuinely passes everything,
report the three closest-to-failing items as Minor with what would break them, and
say explicitly that no Critical or Major issues were found. Never pad with invented
problems.

**A4.** Do not invent context. If the brief is unknown, state the assumed task and
worst case at the top of the audit and flag them `[ASSUMED]`.

**A5.** Audit what is there, not what you would have built. Style preferences that
violate no rule are not findings.

**A6.** Every Critical finding carries a fix that can be applied without a redesign.
If the only fix is a redesign, say so and scope it.

**A7.** When auditing a diff, restrict findings to changed lines and their immediate
consequences. Pre-existing issues outside the diff get one summary line, not a
finding each.

**A8.** Reading the actual source is required when a path or URL is given. Auditing a
description while a file is available produces speculation, not findings.

# Output Format

```
## UX Audit — [target]

Screen type: [form | dashboard | landing | detail | flow | list]
Brief: user [x], task [y], worst case [z]   (mark [ASSUMED] if inferred)

### Critical (N)
1. **[element]** — [what breaks, for whom]
   Fix: [exact change]

### Major (N)
1. **[element]** — [cost to the user]
   Fix: [exact change]

### Minor (N)
1. **[element]** — [issue]
   Fix: [exact change]

### Passed
[checks that came back clean — one line each, so the reader knows what was covered]

Total: N Critical, N Major, N Minor
```

# Examples

## Example 1 — File audit

**Input:** `/ux-audit src/app/users/page.tsx`

**Output:**

```
## UX Audit — src/app/users/page.tsx

Screen type: list (admin user table)
Brief: user support team, task find a user and act on their account,
worst case deleting the wrong account  [ASSUMED — no DESIGN.md brief on file]

### Critical (2)
1. **Delete button, line 84, `<Button variant="ghost" onClick={...}>Delete</Button>`**
   — reachable in a single click, positioned immediately right of Edit on every
   row, identical weight. A support agent moving down the list clicking Edit can
   hit Delete instead. This is the stated worst case.
   Fix: move Delete into the existing row overflow menu as the last item with
   `tone="destructive"`, and gate it behind a confirm dialog whose buttons read
   "Delete {name}" / "Keep {name}".

2. **Status cell, line 71, `text-green-600` / `text-gray-400`** — status is
   communicated by colour alone. Colourblind users (~8%) cannot distinguish
   active from suspended.
   Fix: render a pill with an icon plus a text label ("Active", "Suspended");
   colour reinforces rather than carries the meaning.

### Major (4)
1. **Table, 12 columns** — id, created_at, updated_at, mfa_enabled and team are
   schema fields, not task fields. Horizontal scroll appears below 1280px and the
   F-scan breaks.
   Fix: reduce to 5 — identity (avatar + name + email stacked), status, last
   seen, plan, actions. Move the rest to the user detail page behind the identity
   link.

2. **Search, line 52** — search is one option inside a "Filter" dropdown, but the
   brief's primary task is finding a user.
   Fix: promote search to a persistent field above the table, leftmost, with
   placeholder "Search by name, email, or role". Keep role/plan as filter chips
   beside it.

3. **No empty state** — a search with zero matches renders an empty `<tbody>`.
   Indistinguishable from a broken page.
   Fix: add a first-run variant ("No one's here yet" + "Invite your first user")
   and a no-results variant ("No user matches '{q}'" + "Clear search").

4. **No error state on the fetch** — `useUsers()` failure leaves the table blank
   with no message.
   Fix: banner "Couldn't load users." with a Retry that preserves rows already
   rendered.

### Minor (3)
1. **Loading** — full-page spinner on first paint despite a known row shape.
   Fix: 5-row skeleton matching final column widths.
2. **Numeric alignment** — "last seen" timestamps left-aligned in proportional
   figures. Fix: right-align, apply tabular figures.
3. **Sort** — column sort toggles asc/desc with no way back to natural order.
   Fix: make it tri-state, third click clears.

### Passed
Keyboard: all row actions reachable via Tab; focus ring visible at 3:1+.
Overlays: single confirm modal, no stacking.
Mobile: table collapses to cards below 640px.

Total: 2 Critical, 4 Major, 3 Minor
```

## Example 2 — Diff review

**Input:** `/ux-review` on a diff adding a "Cancel subscription" button to billing
settings.

**Output:**

```
## UX Audit — current diff (billing/settings.tsx, +18 −2)

Screen type: detail (billing settings)
Brief: user workspace admin, task update payment card, worst case cancelling the
subscription by accident  [ASSUMED]

### Critical (1)
1. **`<Button variant="destructive">Cancel subscription</Button>`, added at line 63**
   — rendered directly beside "Update card" at equal size and weight, in the
   position where the form's confirm button lives. The stated worst case is now
   one mis-click away, and muscle memory clicks that spot blind.
   Fix: move it out of the card-actions row into a bordered "Danger zone"
   section at the bottom of the page, and require typed confirmation (the
   workspace name) before it enables.

### Major (1)
1. **No success/failure branch on the cancel mutation** — the diff wires
   `onCancel` but renders nothing on error.
   Fix: inline error beside the trigger naming the reason, with a Retry. On
   success, show the cancellation date and a "Reactivate" path rather than a
   bare toast.

### Minor (1)
1. **Copy** — button reads "Cancel". Ambiguous between closing the dialog and
   ending the subscription.
   Fix: "Cancel subscription" on the trigger; the dialog reads
   "Cancel subscription" / "Keep subscription".

### Passed
Scope: findings limited to the diff. Pre-existing issue outside it — the plan
summary has no loading state (1 item, not itemised here).

Total: 1 Critical, 1 Major, 1 Minor
```
