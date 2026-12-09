---
name: feedback-affordance
description: "Guarantees every interaction answers within 100ms, destructive actions require friction, clickable things look clickable, and notifications land on the right surface."
triggers:
  explicit: ["use feedback-affordance", "/ux-review"]
  implicit: ["add a delete button", "show a toast", "handle the click", "make it feel responsive", "add a confirmation"]
---

# Purpose

An interface that does not answer feels dead. An interface that answers on the wrong
surface, at the wrong volume, or after the user has already clicked twice, feels
broken. And an interface where a destructive action sits one click from muscle memory
is a data-loss incident waiting for a busy Tuesday.

This skill governs three things: **latency** (when the interface answers),
**affordance** (whether the user can tell what is interactive and what is dangerous),
and **surface** (which of the four notification channels a message deserves).

Its rules are derived from the response-time thresholds, optimistic-update, disabled-
control, undo, destructive-action, notification-system, and toast patterns.

# Reasoning Protocol

## Part A — Latency

Perceived speed is a design choice. Response time splits into zones:

| Latency | Reads as |
|---|---|
| under 100ms | instant, direct manipulation |
| under 200ms | instant |
| 200–400ms | tolerable |
| over 400ms | engagement starts breaking (the Doherty Threshold) |

The budget here is **100ms for the acknowledgement of an interaction** — the button
press, the toggle flip, the row highlight. The *work* behind it may take longer, as
long as the interface has already answered.

Decision:

1. Can the acknowledgement render locally in under 100ms? Do that first, always.
2. Is the underlying action reversible and low-stakes? Apply optimistic UI: update the
   interface as if it succeeded, sync in the background, roll back cleanly on failure.
3. Is it irreversible or high-stakes (payment, transfer, delete)? Never optimistic.
   Show a busy state, and never render a confirmation before the server clears it.
4. Does the real work cross 400ms? Add progress feedback so the wait feels responsive
   rather than stalled.

Optimistic UI is a bet on the success case, which is almost always what happens. It
belongs on likes, toggles, favourites, reorders, bookmarks. It does not belong on
charges, bookings, or deletions.

## Part B — Affordance

Clickable must look clickable. Three rules:

- **Links** carry an underline (or an equally unambiguous persistent treatment).
- **Actions** carry button affordance: a filled or bordered surface, not bare text.
- **Primary actions** never render as ghost buttons. Ghost treatment is for
  secondary and tertiary weight only.

The inverse also holds: things that are not clickable must not carry interactive
styling, or users click them and nothing happens.

### Destructive actions are a design language, not a red button

Every destructive action needs friction proportional to how irreversible it is.

| Reversibility | Required friction |
|---|---|
| Undoable, low cost | Execute immediately + time-limited undo with a visible countdown |
| Recoverable (soft delete) | Two-step confirm naming the action, plus a recovery window |
| Irreversible | Typed confirmation — the user types the resource name |
| Irreversible and catastrophic | Typed confirmation **and** a scheduled cooldown (e.g. 14 days to cancel) |

Additional hard rules:

- **Name the action on the button.** "Delete project" / "Keep project" beats "Yes" /
  "No" — the verb is the warning, and nobody reads "Are you sure?".
- **Never place a destructive button where confirm usually sits.** Muscle memory
  clicks primary positions blind. Moving delete out of that spot keeps autopilot from
  reaching it.
- **Red is a budget — spend it on destruction only.** A red logout button cries wolf,
  and then the real delete looks routine.
- **Bury irreversible deletion in a bordered, labelled danger zone** at the bottom of
  the page. Geography itself is friction.
- **Prefer undo over confirmation** where the action is recoverable. "Are you sure?"
  punishes everyone for one person's mistake; undo punishes nobody.
- **Soft delete:** the item leaves the screen, not the database. Set a deleted flag,
  keep it recoverable (e.g. 30 days), then purge. Deletion is a state, not an event.
- **Delayed send:** where a short hold prevents the worst outcome, turn the delay into
  the feature — hold the action ~10s with a visible countdown.

### Disabled controls

A disabled button drops out of the tab order, so keyboard users skip past it and
screen readers stay silent — the block exists but nothing announces it. Pointer
events are dead on it, so a tooltip meant to explain the block never fires: the reason
is unreachable by design. Greyed labels also tend to fail contrast, landing near
1.9:1 against the 4.5:1 threshold.

Therefore: **keep the button live and validate on click.** Light up the fields that
are blocking submit and move focus to the first one, so the path forward is visible.
Name the blocker in reachable text, never in a tooltip attached to a dead control.

Disabled and loading are different states. During a request, hold focus, show a
spinner, report `aria-busy`. Greying out mid-request throws away the user's place.

## Part C — Surface

A notification is not one component. It is a system of four surfaces delivering the
same content at four volumes:

| Surface | Persistence | Use for |
|---|---|---|
| **Toast** | Auto-dismiss | Low-priority, non-blocking acknowledgement |
| **Banner** | Until manually cleared or condition ends | Degraded service, offline, persistent context |
| **Modal** | Blocks until the user acts | Only genuinely blocking decisions |
| **Badge** | Until the count is resolved | Passive unread counts |

**The trigger picks the volume.** Let the event's severity choose the surface: a new
message fits a toast; a degraded-service warning a banner; a blocking card-declined
error a modal; an unread count a badge.

Over-escalating backfires. Route everything to the loudest surface and you get zero
attention, because users learn to tune the noise out.

### Toast rules

- **Position:** bottom-right on desktop, top edge on mobile. The screen centre is
  off-limits — it covers what users are working on and blocks clicks.
- **Timing by severity:** routine info auto-dismisses in ~4s; warnings hold ~7s;
  critical errors stay until the user acknowledges them.
- **Never auto-dismiss an error.** Errors are inline (field-level), banner
  (connection-level), or modal (blocking). A 4-second toast is not an error surface —
  it disappears before it is read and leaves no record.
- **Stack cap: 3 visible.** Newest enters at the bottom, older ones float up and out,
  the rest queue. Never pile them.
- **Always give a way out:** close button on desktop, swipe-to-dismiss on mobile, and
  a timer that pauses on hover so people can finish reading.
- **Offer undo** on toasts that follow a reversible action, with a visible countdown
  (a draining ring or bar) so users know how long their second chance lasts.
- **Never rely on colour alone.** Colour-code by type, but pair each with an icon and
  an accent border — roughly 8% of users cannot tell the colours apart.
- **Never queue modals on top of each other.** Several toasts stack and breathe;
  several modals are a trainwreck.

# Rules

**F1.** Every interactive element acknowledges input within 100ms, locally, before
any server round-trip.

**F2.** Optimistic updates are permitted only for reversible, low-stakes actions, and
must roll back cleanly on failure.

**F3.** Never show a charge, booking, or confirmation before the server has cleared it.

**F4.** Every async action has both a loading state and an error recovery path. A
loading state without a defined failure branch is incomplete.

**F5.** No destructive action is reachable in a single click. Minimum: two-step
confirm naming the action. Irreversible: typed confirmation.

**F6.** Destructive buttons never occupy the position where confirm usually sits.

**F7.** Red / `destructive` colour is reserved for destructive actions only.

**F8.** Links are underlined. Actions have button affordance. Primary actions are
never ghost buttons.

**F9.** Submit buttons stay enabled; validation runs on click, flags the blocking
fields, and moves focus to the first one.

**F10.** Toasts are never used for errors. Errors are inline, banner, or modal per the
surface table.

**F11.** Toast auto-dismiss is ~4s for info, ~7s for warnings, and never for
critical, which persists until acknowledged. The timer pauses on hover.

**F12.** At most 3 toasts visible at once. The rest queue.

**F13.** Type is never communicated by colour alone. Every status pairs colour with
an icon and a text label.

**F14.** Modals are reserved for blocking decisions and never stack.

**F15.** Loading is not disabled: mid-request controls hold focus, spin, and set
`aria-busy`.

# Output Format

When reviewing or specifying interaction behaviour:

```
## Feedback & affordance — [screen or component]

Latency
- [element]: acknowledgement in <100ms via [mechanism]
- [async action]: optimistic? [yes/no + reversibility justification]

Affordance
- [element]: [link/button/text] — [affordance treatment]
- [destructive action]: reversibility = [level] → friction = [required mechanism]

Surfaces
- [event]: severity = [low/degraded/blocking/passive] → surface = [toast/banner/modal/badge]
- toast config: position [x], dismiss [Ns], hover-pause [yes], undo [yes/no], stack cap 3

Violations found: [list, each with the specific fix] or none
```

# Examples

## Example 1 — Delete button

**Before:**

```jsx
<tr>
  <td>{user.name}</td>
  <td><button onClick={edit}>Edit</button></td>
  <td><button onClick={del} className="text-red-500">Delete</button></td>
</tr>
```

Problems: delete is one click away, in the row action group where muscle memory
lands; red text with no button affordance; red spent on a row action; no undo; hard
delete.

**After:**

```jsx
<tr>
  <td>{user.name}</td>
  <td><button onClick={edit} className="btn-secondary">Edit</button></td>
  <td>
    <OverflowMenu>
      <OverflowItem onSelect={beginDelete} tone="destructive">
        Delete user
      </OverflowItem>
    </OverflowMenu>
  </td>
</tr>

{/* two-step, verb on the button, away from the confirm position */}
<ConfirmDialog
  title="Delete {user.name}?"
  body="Their 3 open projects will be reassigned. You can undo for 5 seconds."
  confirmLabel="Delete user"
  cancelLabel="Keep user"
  tone="destructive"
  onConfirm={softDelete}   {/* flag, not purge — 30-day recovery */}
/>

{/* success surface: toast with countdown + undo */}
toast.success("User deleted.", { duration: 5000, action: { label: "Undo", onClick: restore }, countdown: true })
```

For an irreversible resource (deleting a workspace), escalate to typed confirmation:
the user types the workspace name before the button enables.

## Example 2 — Notification routing

**Before:** every event fires `toast(...)`: save success, validation failure, network
loss, permission denied, unread count.

**After:**

```
Save success        → inline confirmation at the field, not a toast
Validation failure  → inline under the field, colour + icon + message
Network loss        → persistent banner until connectivity returns
Permission denied   → modal (genuinely blocking, needs a decision)
Unread count        → badge
Export finished     → toast, 4s, bottom-right, hover-pause
```

## Example 3 — Disabled submit

**Before:**

```jsx
<button disabled={!form.isValid} className="opacity-50">Create account</button>
```

Out of tab order, no announcement, tooltip never fires, and `opacity-50` reads as
loading rather than blocked.

**After:**

```jsx
<button onClick={handleSubmit} aria-busy={submitting}>
  {submitting ? <Spinner /> : null} Create account
</button>

function handleSubmit() {
  const firstInvalid = validate(form);
  if (firstInvalid) {
    setFieldErrors(firstInvalid);        // flag the blockers
    focusRef(firstInvalid[0]).focus();   // move focus to the first one
    announce(`${firstInvalid.length} fields need attention`);  // reachable text
    return;
  }
  submit();
}
```
