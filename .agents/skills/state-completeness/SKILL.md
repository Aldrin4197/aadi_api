---
name: state-completeness
description: "Guarantees all six UI states — loading, empty, partial, error, success, offline — are specced before implementation begins, and rejects specs that are missing any."
triggers:
  explicit: ["use state-completeness", "/ux-design"]
  implicit: ["spec a screen", "wireframe this", "design the states", "before you build the UI"]
---

# Purpose

AI agents design the success state, because the success state is what the prompt
described. Everything else — the first paint, the empty table, the half-loaded page,
the failed request, the dropped connection — gets improvised at render time, which
usually means it does not get designed at all.

The observable symptom is a first paint that feels broken, a blank body where a table
should be, and an error whose only exit is "OK."

This skill makes the six states a spec requirement, not an implementation afterthought.
A UI spec missing one or more states is rejected before any code is written.

# The six states

| State | Definition | Default treatment |
|---|---|---|
| **loading** | Request in flight, no data yet | Chosen by what you know — see the loading decision table |
| **empty** | Request succeeded, zero rows | Context-specific copy + one primary CTA |
| **partial** | Some data arrived, some failed or is still coming | Render what you have, mark what you don't |
| **error** | Request failed | Recovery path matched to severity and surface |
| **success** | Action completed | Confirmation at the point of attention |
| **offline** | No network, or connection lost mid-session | Explicit banner + queued/retryable actions |

Every screen ships all six. A screen that genuinely cannot reach one — an entirely
local calculator has no offline state — must say so explicitly in the spec. Silence
is not a waiver.

# Reasoning Protocol

## Step 1 — Enumerate before designing

For each data region on the screen, list all six states before drawing any of them.
A screen with a table and a sidebar has twelve state slots, not one.

## Step 2 — Choose the loading pattern from what you know

Loading is a system, not a default. One pattern applied everywhere is the tell of a
lazy UI. Pick from evidence:

| What you know | Pattern | Threshold |
|---|---|---|
| Nothing, resolves fast | **No indicator at all** | under ~300ms |
| The content's shape (cards, rows, article) | **Skeleton** matching the final layout | wait exceeds ~300ms |
| Short wait, unknown duration | **Spinner**, small and local | under ~3s |
| The percentage | **Progress bar** + real meta (time left, speed) | over ~3s |
| The action is reversible | **Optimistic update**, reconcile in background | immediate |

Sub-300ms responses show nothing. A brief flash of a loading state reads as a
glitch, not as feedback — the flicker is more broken-feeling than the delay.

Never stretch a spinner across a full-page load: an endless spinner with no context
reads as frozen. Never use a skeleton on every fetch regardless of shape or duration.

## Step 3 — Classify which empty you are in

There are four kinds of empty, and they are not interchangeable:

| Kind | Cause | Copy direction | CTA |
|---|---|---|---|
| **First run** | Nothing has ever existed | Teach what goes here | The action that creates the first item |
| **No results** | Query matched nothing | Say the search found nothing | Broaden or clear the search |
| **Error** | Fetch failed | Say it failed, not that it's empty | Retry |
| **Filtered out** | Filters excluded everything | Name the active filters | Clear filters |

Shipping one generic screen for all four is a defect. "No results." with no action is
not an empty state; it is a dead end.

Rules for every empty:

- Include a small illustration or icon. A blank body reads as broken — users cannot
  tell "nothing here yet" from a real failure, and one visual marks it intentional.
- Include exactly one primary CTA: the next step the user would take if they knew what
  to do. Not "Try refreshing."
- Write like a product, not a log file. No "Result set empty", no "ERROR 404".
- On first run, consider a ghost preview of what a real item will look like. The empty
  state is the best onboarding moment available.

## Step 4 — Match every error to a surface and give it an exit

Severity drives the surface. The more an error interrupts, the more space it occupies
— and the reverse.

| Error type | Surface |
|---|---|
| Field validation | Inline, anchored under the input, small and specific |
| Transient (network blip, rate limit) | Toast or banner |
| Lost connection | Persistent banner until connectivity returns |
| Blocking (crash, permission denied, declined card) | Modal |

Every error needs an exit that is not "OK": a Retry, an Undo, a link to support, or
expandable technical details. A dead-end dialog leaves people stuck.

Copy names what broke, why, and what to do next, in plain specific language. Never
ship "Error 500 — An error occurred".

Prefer prevention: live inline validation that turns each criterion green as it is
met stops most errors before submit. Validating only on submit tells people they
failed after the fact.

## Step 5 — Place success where attention already is

Confirm success inside the field or beside the control the user just acted on.
Toasts steal focus and disappear before they are read. Reserve toasts for events the
user did not directly trigger.

## Step 6 — Spec partial and offline explicitly

**Partial:** some regions loaded, others failed or lag. Render what arrived; mark what
did not. Never blank the whole screen because one widget failed, and never render a
failed widget as if it succeeded.

**Offline:** state it before the user discovers it. Persistent banner, explicit
distinction between "this is stale cached data" and "this is live." Queue or disable
actions that cannot complete, and say which. Autosave claims are the classic lie
here — "Saved." with the network down is a false confirmation; show "Offline — changes
held" instead.

# Rules

**R1.** Reject any UI spec missing one or more of the six states. Output the missing
list and stop. Do not proceed to implementation with gaps.

**R2.** Choose the loading pattern from the decision table. "Skeleton" is not a
default; it requires a known content shape and a wait over ~300ms.

**R3.** A skeleton must match the final layout — same row count, same column widths.
A skeleton that reshapes into different content on arrival is a second layout shift.

**R4.** Every empty state carries one primary CTA. An empty without an action fails
the gate.

**R5.** Classify the empty as first-run / no-results / error / filtered-out. Do not
reuse one screen for multiple kinds.

**R6.** Every error carries a recovery path. An error whose only control is
"OK" or "Close" fails the gate.

**R7.** Errors never surface raw codes without human guidance. "Error 500" alone
fails the gate.

**R8.** Show no loading indicator for a response that resolves under ~300ms.

**R9.** Disabled and loading are distinct states and must be visually distinct.
Disabled is a grayscale fill with a not-allowed cursor. Loading is an in-field or
in-button spinner that blocks input to prevent double submits, holds focus, and
reports `aria-busy`. Faking disabled with `opacity: 0.5` reads as loading.

**R10.** A screen genuinely unable to reach a state must declare it: `offline: N/A —
no network dependency`. Undeclared absence is a missing state.

**R11.** State count multiplies per data region, not per screen.

# Output Format

```
## State spec — [screen name]

### [region: e.g. User table]
loading:  [pattern] — [why, from the decision table]
empty:    [kind] — "[copy]" — CTA: [label]
partial:  [what renders, what is marked]
error:    [surface] — "[copy]" — recovery: [action]
success:  [where confirmation appears]
offline:  [behaviour] or N/A — [reason]

### [region 2]
...

## Gate result
States specced: N/N across M regions — PASS
```

or, on failure:

```
## Gate result — FAIL
Missing states:
- [region]: [state]
- [region]: [state]

Spec rejected. Fill these before implementation.
```

# Examples

## Example 1 — Rejected spec

**Before** (agent's spec): a users table component with columns and a delete button.

**Skill response:**

```
## Gate result — FAIL
Missing states:
- User table: loading
- User table: empty
- User table: partial
- User table: error
- User table: offline
- Delete action: success
- Delete action: error

Spec rejected. 7 slots unfilled across 2 regions. Fill these before implementation.
```

## Example 2 — Passing spec

**After:**

```
## State spec — Users admin

### User table
loading:  Skeleton, 5 rows matching final column widths — content shape is known
          (rows) and initial fetch exceeds ~300ms. Spinner would not set the
          layout expectation.
empty:    first-run — "No one's here yet. Invite your team to get started." —
          CTA: "Invite your first user"
          (distinct variant) no-results — "No user matches 'qa'." —
          CTA: "Clear search"
          (distinct variant) filtered-out — "All 40 users filtered out by
          Role: Admin." — CTA: "Clear filters"
partial:  Table renders rows that arrived; failed segment shows inline retry
          rather than blanking the loaded rows.
error:    Banner — "Couldn't load users. Your connection dropped mid-request." —
          recovery: Retry (keeps any rows already rendered)
success:  Row updates in place. No toast for a load.
offline:  Persistent top banner "You're offline — showing the last loaded list."
          Invite and Delete disabled with the reason in reachable text.

### Delete action
loading:  In-button spinner, aria-busy, input blocked to stop double submit.
          Button is NOT greyed — greying mid-request drops focus.
empty:    N/A — no list surface.
partial:  N/A.
error:    Inline beside the trigger — "Delete failed. This user still has
          3 open projects." — recovery: "View projects" or "Force delete".
          Never a bare toast: the failure needs the reason visible.
success:  Toast with visible countdown — "User deleted." — Undo, 5s.
          Underlying delete is soft: 30-day recovery window.
offline:  Action refused up front — "Reconnect to delete."

### Search field
loading:  No indicator under ~300ms. Debounced autocomplete over ~300ms shows
          an in-field spinner.
empty:    no-results — "No matches for 'qx'. Try a name, email, or role." —
          CTA: popular searches + category jumps. Never a dead end.
partial:  N/A.
error:    Inline under field — "Search is unavailable right now." —
          recovery: Retry, plus the unfiltered list stays visible.
success:  Results list; focus ring visible throughout for keyboard use.
offline:  Searches cached results only, with the banner noting it.

## Gate result
States specced: 18/18 across 3 regions (6 declared N/A with reason) — PASS
```
