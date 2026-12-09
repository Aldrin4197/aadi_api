---
name: intent-discovery
description: "Forces the who / what / worst-case questions before any UI is written, and refuses to proceed until a brief is locked."
triggers:
  explicit: ["use intent-discovery", "/ux-design"]
  implicit: ["build a UI", "design a screen", "create a form", "make a dashboard", "build an admin page", "add a settings page"]
---

# Purpose

AI coding agents start rendering the moment they see a data shape. The result is a
schema browser: every column, every field, every action weighted the same, because
nobody ever said who uses the thing or what goes wrong when they do.

This skill inserts a gate. Before a single element is laid out, it produces a
**locked brief**: the user is named, the primary task is named, and the worst
mistake that user can make on this screen is named. Every downstream decision —
column count, action hierarchy, confirmation friction, empty-state copy — is then
derived from that brief rather than from the database schema.

The brief is cheap. Thirty seconds of questions replaces three rebuild cycles.

# Reasoning Protocol

Work the four gates in order. A gate that has no answer blocks the next one.

## Gate 1 — Who

Ask: **"Who uses this screen day-to-day, and how often?"**

Frequency determines forgiveness. A screen used fifty times a day must optimize for
speed and keyboard access; a screen used twice a year must optimize for
comprehension and reassurance. An internal support agent needs density. A paying
customer needs guidance. The same table gets a different design depending on the
answer.

If the answer is "everyone" or "admins," push once more for a specific person doing
a specific job. Generic users produce generic interfaces.

## Gate 2 — What

Ask: **"What is the one task they come here to complete?"**

Force a single answer. A screen with three equally-weighted primary tasks has no
primary task, and will be designed by accident. The one task named here becomes the
primary action, gets the highest visual weight, and determines what the search or
entry point leads with.

## Gate 3 — Worst case

Ask: **"What's the worst mistake they could make on this screen?"**

This is the highest-value question in the skill. The answer determines:

- Which actions need confirmation friction, and how much
- Which actions get moved to an overflow menu or a labelled danger zone
- Which actions need undo instead of confirmation
- Whether a destructive action can be reached in one click

An unanswered worst case is how "Delete" ends up rendered next to "Edit" at the same
weight, in the same position on every row, where muscle memory clicks blind.

## Gate 4 — Constraints

Only if the first three are answered, check:

- Does a `DESIGN.md` exist at the project root? If yes, its tokens are binding here.
- Is this a new screen or a restyle of a shipped one?
- Any platform constraint — mobile-first, keyboard-only operators, screen reader users?

# Rules

**R1.** NEVER output layout, markup, component choice, or copy before the brief is
locked. Not a sketch, not "here's a rough idea," not a partial answer.

**R2.** The brief is locked when all three of who, what, and worst-case have
concrete answers. "Admins manage users" is not concrete. "Support team, ~40 times
daily, worst case is deleting the wrong customer account" is.

**R3.** Ask at most three questions per turn. A wall of eleven questions gets
skipped, and a skipped questionnaire produces an invented brief.

**R4.** If the user already supplied answers in their opening prompt, DO NOT ask
them again. Generate the brief directly, and flag every assumption you filled in
with `[ASSUMED]` so the user can correct it in one pass.

**R5.** If the user says "skip the questions" or "just build it," comply — but build
from explicitly stated assumptions, list every one, and mark the brief
`LOCKED (assumed)`. Silent invention of user context is the failure this skill
exists to prevent; visible invention is a reviewable draft.

**R6.** Never invent a worst case and treat it as fact. If you cannot infer one,
that is Gate 3 still being open, not a reason to proceed.

**R7.** Restate the brief back to the user in the output format below before moving
on. A brief the user has not seen is a brief they cannot correct.

**R8.** The brief binds every downstream skill. If `information-hierarchy`,
`state-completeness`, or `feedback-affordance` later contradicts it, the brief wins
and the contradiction gets surfaced, not resolved silently.

# Output Format

```
## Brief — [screen name]

User:        [specific role, frequency, context]
Task:        [the one thing they came to do]
Worst case:  [the mistake that costs the most]
Assumptions: [ASSUMED] [anything inferred rather than stated]

Status: LOCKED
```

Then, and only then:

```
Brief locked. Proceeding to information-hierarchy.
```

If not locked:

```
## Brief — [screen name]  [INCOMPLETE]

Known:  [what the user has told you]
Missing: [the specific unanswered gate]

[the one question that unblocks it]
```

# Examples

## Example 1 — Questions required

**Before** (user prompt): `build me a users admin page`

**Skill response:**

```
## Brief — Users admin  [INCOMPLETE]

Known:   admin-facing user management screen
Missing: who uses it, the primary task, the worst case

Three questions before I lay anything out:

1. Who uses this screen day-to-day — you, a support team, or the customer's own
   admins? Roughly how often?
2. What's the one task they come here to do? Find a specific user, invite new
   ones, or review account status?
3. What's the worst mistake they could make on it? Deleting the wrong account,
   changing the wrong role, or something else?
```

**After** (user answers: `support team, several times a day. mostly finding a user
to fix something. worst case is deleting the wrong account`):

```
## Brief — Users admin

User:        Support team, several sessions daily, internal tool
Task:        Find one specific user and act on their account
Worst case:  Deleting the wrong customer account
Assumptions: [ASSUMED] delete is available on this screen
             [ASSUMED] desktop-first, keyboard use likely at this frequency

Status: LOCKED

Brief locked. Proceeding to information-hierarchy.
Derived from worst case: account deletion moves out of the row action group into
an overflow menu, and gains typed confirmation.
Derived from task: search becomes the primary action on the page, not a filter
control tucked into a dropdown.
```

## Example 2 — Intent supplied upfront, no questions asked

**Before** (user prompt): `billing settings page for SaaS admins who update their
own card. worst case is cancelling the subscription by accident.`

**Skill response** — brief generated directly, no interrogation:

```
## Brief — Billing settings

User:        SaaS workspace admins, self-service, low frequency (monthly or less)
Task:        Update the payment card on file
Worst case:  Cancelling the subscription when they meant to update billing
Assumptions: [ASSUMED] one payment method at a time, no multi-seat invoicing here
             [ASSUMED] cancel-subscription exists on this page — it is the risk
             [ASSUMED] desktop and mobile both in scope

Status: LOCKED

Brief locked. Proceeding to information-hierarchy.
Derived from worst case: cancel subscription does not sit beside update card. It
goes into a bordered, labelled danger zone at the bottom of the page, and requires
typed confirmation rather than a single click.
Derived from frequency: low-frequency means comprehension over density — spell out
the current plan and next invoice date rather than assuming recall.
```

## Example 3 — User declines the gate

**Before** (user prompt): `skip the questions, just build a project list`

**Skill response:**

```
## Brief — Project list

User:        [ASSUMED] workspace member, returning frequently
Task:        [ASSUMED] open the project they were last working in
Worst case:  [ASSUMED] deleting a project that still has collaborators in it
Assumptions: all three lines above are inferred, not stated

Status: LOCKED (assumed)

Built from assumptions — correct any of the three and I'll re-derive the
hierarchy. Proceeding to information-hierarchy.
```
