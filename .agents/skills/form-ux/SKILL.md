---
name: form-ux
description: "Designs forms that group by task, label above the field, validate on blur, disclose progressively, and default sensibly — plus the OTP, password, date, upload, and slider systems."
triggers:
  explicit: ["use form-ux", "/ux-design"]
  implicit: ["build a form", "create a form", "design a signup", "add input fields", "checkout flow", "settings page", "wizard"]
---

# Purpose

Forms are where a schema-shaped interface does the most damage, because a form rendered
in database order asks the user to think like the database. Fields arrive in column
order rather than task order, labels hide inside placeholders, validation fires while
someone is still typing, and a twelve-field wall appears where four steps should have
been.

This skill governs form structure — grouping, labels, validation timing, disclosure,
defaults — and the five input systems that are repeatedly gotten wrong: OTP, password
strength, date pickers, file upload, and range sliders.

# Reasoning Protocol

## Step 1 — Group by logical section, not database order

Group fields by the user's task and context, never by table structure or an arbitrary
count. Personal, Shipping, Payment, Review — each step earns its own screen because it
means something, not because it holds four fields.

Three fields read effortlessly; twelve in a row trigger scroll fatigue. Chunking lowers
cognitive load before it breaks. But split by meaning: a break made on an arbitrary
number feels random.

Settings pages follow the same rule. A flat list of twenty rows becomes three scannable
sections the moment it mirrors user intent instead of the data model.

## Step 2 — Place labels above the field

The label lives **outside and above** the field, with helper text below it. A
placeholder is never the label.

**Reason:** a placeholder-as-label vanishes the moment someone starts typing, and the
user loses the question they were answering mid-entry.

## Step 3 — Time the validation

| Timing | Verdict | Why |
|---|---|---|
| On every keystroke | **Never** | Flags a field as wrong before the word is finished |
| On blur | **Default** | Feedback lands after they're done with the field, before submit |
| On submit only | **Too late** | Ten fields filled, then a wall of errors at once |
| Live, after first error | **Required** | Once a field has errored, revalidate live so the message clears the instant it's fixed |

Confirm success too — a check mark inside the field tells the user a field is right, not
only when something is wrong. Confirm **inside the field**, where attention already is;
toasts steal focus and disappear before they're read.

For password requirements, show the checklist **as they type** and tick each rule green
before submit. Never reveal the rules only after a failed attempt.

**Exception — submit gating.** The submit button itself is never disabled to signal
invalid fields. A disabled button drops out of the tab order, is invisible to screen
readers, and its explanatory tooltip can never fire because pointer events are dead on
it. Keep the button live, validate on click, light up the blocking fields, and move
focus to the first one.

## Step 4 — Disclose progressively

Hide advanced fields behind a toggle until they are needed. Keep the common path short
while the depth stays one click away.

In settings, collapse advanced options behind an expandable section. In a checkout, do
not render the company VAT field to every individual buyer.

**Disclosure mechanics:** an accordion header is a real `<button>`, not a `<div>`, with
`aria-expanded` reflecting state and `aria-controls` pointing at the panel, so Enter and
Space toggle it and the focus ring shows.

`height: auto` cannot be animated — the transition snaps. Use `display: grid` with
`grid-template-rows` from `0fr` to `1fr`, or measure `scrollHeight` and animate to a
pixel value. Drive the chevron rotation from the same timing curve as the panel; even
roughly ten frames of lag between the two reads as broken.

Decide single-open versus multi-open deliberately: sequential steps stay single-open,
FAQ lists let several breathe. When an item near the bottom expands, anchor the tapped
header so the list does not jump under the user.

## Step 5 — Default sensibly

Pre-fill what you already know. Every field left blank that could have been filled is
work pushed onto the user for no reason.

Never leave a destructive default on. An opt-out checkbox for a paid add-on, a
pre-ticked "delete all data" box, or a default-publish toggle is a decision the user did
not make.

Give every changed value a **modified indicator** plus a **per-setting reset**, so one
override can be reverted without nuking the rest.

### Apply model matches blast radius

| Change | Apply model |
|---|---|
| Light toggle, low stakes | Commit instantly, with a saved confirmation |
| Identity fields (email, name) | Explicit Save / Cancel, completed by a real click |
| Irreversible (delete account) | Quarantined behind a visual wall, gated by typing the exact resource name |

### Autosave must not lie

Never write on every keystroke. Debounce: start a timer when typing pauses, reset it on
each key, commit one clean write after roughly **800ms** of silence.

Model the status indicator as an explicit state machine — typing, saving, saved,
offline, error. Users trust the pill more than the feature, so it must never read
"Saved" when the write never landed.

When the connection drops, queue edits locally, surface a badge counting what is
pending, and drain the queue oldest-first on reconnect. With two tabs on one document,
last-write-wins can silently erase an hour of work — merge or warn, never overwrite in
silence. Guard the exit with a `beforeunload` prompt when unsaved work exists.

# Input systems

## OTP — a system, not six boxes

- Model the field as **one string**, not six independent values. The boxes are a view of
  a single source of truth.
- Treat **paste as the primary path**: strip spaces and non-digits
  (`value.replace(/\D/g, "")`) and distribute across all boxes at once.
- **Auto-advance** focus as each digit lands. Backspace on an empty box jumps to the
  previous one and clears it, so correcting a typo never traps the cursor.
- On mobile set `inputmode="numeric"` and `autocomplete="one-time-code"` so the OS
  surfaces the SMS code as a one-tap autofill.
- Throttle resend behind a visible **30s** countdown. Without it users spam the button,
  hit `429 Too Many Requests`, and get temporarily banned.
- Give instant feedback on submit: a wrong code shakes, clears, and refocuses; a correct
  code locks each box green with a check and a "Verified" state. Never leave a wrong code
  sitting silently.

## Password strength — real-time, not a rules list

- Strength is **entropy**, not a checkbox tally. A longer passphrase beats a mandatory
  symbol every time. Do not treat capital-and-symbol as proof of real strength.
- Show a live **strength meter** that coaches as they type, plus the requirements
  checklist ticking green in real time.
- Add an **eye toggle** to unmask. Masked dots cause silent typos users cannot catch.
- **Never block paste.** Password managers fill longer, stronger passwords than anyone
  types by hand.
- Offer a **generated password**: one tap for a unique, saved, never-reused credential.

## Date pickers — typed input plus calendar

- **Presets cover roughly 90% of cases.** Offer Today, Yesterday, Last 7 days, Last 30
  days, Last quarter as one-click options; reserve a custom range for the remainder.
- Custom range must be legible: hovering paints a live preview, the first click locks the
  start, the second locks the end, and the edges stay **draggable** to refine without
  starting over.
- **Show two months side by side** so a range can cross a month boundary naturally. Never
  force four "next" clicks to reach a nearby date. Widen to three on large screens.
- Full keyboard support: arrows move across the grid, the date can be **typed directly**,
  Enter confirms, Escape closes, Page Up jumps a month, Shift+Page Up jumps a year.
- **Mobile is not a popover.** Use a full-screen sheet that scrolls vertically, keep today
  anchored at the top, and put a large confirm button at the bottom within thumb reach.

## File upload — progress, cancel, error state

Upload is a system of states — drag feedback, honest progress, error recovery, preview,
queue — not a bare file input.

- The dropzone answers the moment a file hovers: **border, glow, and copy shift**, three
  signals before the drop, so nobody hesitates over a dead zone.
- Show **percent complete and time remaining**. A spinner hides the truth; the user needs
  enough information to decide whether to wait or walk away.
- Provide **cancel** during upload.
- When an upload dies at 90%, never make them start over. **Inline retry** keeps the file
  loaded and resumes in one tap.
- A filename is not feedback. Show the **thumbnail, type, and size** as proof the right
  file arrived.
- In a multi-file queue, each item gets its own progress and its own retry — one failure
  never blocks the other nine.

## Range sliders — always show the value

- **Fill the track.** The filled length left of the thumb *is* the value, readable at a
  glance. A bare track forces the user to eyeball the thumb position and guess.
- **Float the value in a tooltip** above the thumb while dragging, so the exact number
  stays visible where the eye already is. Dragging is imprecise — a finger cannot
  reliably land on an exact value, and the readout flickers between 47 and 48. Design
  around that instead of pretending it is not there.
- **Make the whole row draggable.** A 4px hairline is a moving target that cursors keep
  missing.
- **Snap to steps** when clean values matter, with visible ticks. Free continuous dragging
  lands on 47.3; nobody wants 47.3.
- Support a **two-thumb range** with a filled band between the handles for min/max cases.
- **Keyboard-operable:** arrows step by one, Home and End jump to the extremes.

## Input masking — for structured numbers

- Group digits four-by-four: a space every four characters turns an unreadable 16-digit
  run into `4242 4242 4242 4242`.
- The leading digit names the brand — 4 Visa, 5 Mastercard, 3 Amex. Surface the card mark
  inline as they type.
- When you auto-insert a separator, **keep the caret** right after the character just
  typed. Jumping it to the end breaks editing.
- Validate on blur, not on keystroke. Flagging "Invalid card" mid-entry reads as
  premature.
- **Strip junk on paste** and reformat to your own grouping rather than rejecting the
  input.
- **Show formatted, store raw.** Persist the unformatted digits, never the separators.

# Rules

**F1.** Fields are grouped by logical section and user task, never by database column
order or an arbitrary count.

**F2.** Labels sit above the field. A placeholder is never the only label.

**F3.** Validation runs on blur, never on keydown. After a field's first error, that
field revalidates live.

**F4.** Success is confirmed inside the field, not by toast.

**F5.** Errors combine colour + icon + message. A border-only red is invisible to roughly
8% of users.

**F6.** Advanced fields are hidden behind progressive disclosure until needed.

**F7.** Known values are pre-filled. No destructive option is ever on by default.

**F8.** Submit buttons are never disabled to signal validation problems. Validate on
click, flag the blocking fields, move focus to the first.

**F9.** Long forms are chunked into steps grouped by meaning, with one progress
indicator, per-step validation, and state persisted across Back and refresh.

**F10.** A step-one error never surfaces for the first time on step four.

**F11.** The apply model matches blast radius: instant for light toggles, explicit save
for identity fields, typed confirmation for irreversible ones.

**F12.** An autosave indicator never reads "Saved" unless the write landed. Status is an
explicit state machine: typing / saving / saved / offline / error.

**F13.** OTP is modelled as one string with paste distribution, auto-advance,
`autocomplete="one-time-code"`, and a resend countdown.

**F14.** Password fields show a live strength meter and checklist, an eye toggle, allow
paste, and offer generation.

**F15.** Date pickers provide presets first, typed input plus calendar, two visible
months, full keyboard support, and a full-screen sheet on mobile.

**F16.** File upload provides drag feedback, percent plus time remaining, cancel, inline
retry that preserves the file, and preview showing type and size.

**F17.** Range sliders always display the current value, fill the track, expand the hit
area to the row, snap to steps, and support arrow / Home / End.

**F18.** Disabled and loading are visually distinct states. Disabled is a grayscale fill
with a not-allowed cursor. Loading shows an in-field spinner, blocks input to prevent
double submits, holds focus, and sets `aria-busy`. Faking disabled with `opacity: 0.5`
reads as loading.

# Output Format

```
## Form spec — [form name]

### Sections
1. [Section name] — [why this grouping, what task it serves]
   - [field]: [type] — label above, helper "[text]"
     validation: on blur — "[error copy]"
     default: [value or empty + reason]
2. ...

### Disclosure
[fields hidden behind a toggle, and the trigger label]

### Apply model
[each field or group]: [instant | explicit save | typed confirm] — [blast radius]

### Progress
[steps: names, indicator type, per-step validation, persistence mechanism]
or: single screen — n fields, n sections

### Input systems in use
[OTP | password | date | upload | slider | masking] — [the specific requirements met]

### Field states
All six designed: default, focus, error, success, disabled, loading
```

# Examples

## Example 1 — Signup form

**Before:** twelve fields in one scrolling column, in schema order — `id`, `email`,
`password`, `password_confirm`, `first_name`, `last_name`, `company`, `company_size`,
`role`, `phone`, `referral_source`, `accepts_terms`. Placeholder-only labels. Submit
disabled until every field validates. Errors appear only after clicking Submit.

**After:**

```
## Form spec — Create account

### Sections
1. Your account — the credential, first, because it is the point of the form
   - Email: text, inputmode="email", autocomplete="email"
     label above, helper "We'll send a verification link"
     validation: on blur — "Enter a valid email address, like name@company.com"
     default: empty
   - Password: password system (see below)
     default: empty

2. About you — identity, asked only after the account exists
   - First name / Last name: two text fields, side by side
     autocomplete="given-name" / "family-name"
     validation: on blur — "Enter your first name"
     default: empty
   - Company: text, autocomplete="organization"
     default: empty
     helper "Optional — leave blank if this is personal"

3. How you'll use it — the one question that changes onboarding
   - Role: select — Founder / Engineer / Designer / Other
     default: unselected, never pre-picked. A default here would silently
     route every user into the wrong onboarding.

### Disclosure
- Company size, phone, and referral source hidden behind "More details" —
  asked after signup, not during. Removing four fields from the first screen.
- accepts_terms stays visible: a legal requirement cannot be disclosed away,
  and it is never pre-ticked.

### Apply model
Explicit save — identity and credential fields, completed by a real click on
"Create account".

### Progress
Single screen, 5 visible fields, 3 sections. No stepper: five fields do not
justify one, and a stepper here would add clicks without reducing load.

### Input systems in use
Password:
- Live strength meter (entropy-based, not a checkbox tally) + requirements
  checklist ticking green as each rule is met, before submit
- Eye toggle to unmask
- Paste allowed — password managers fill stronger passwords than anyone types
- "Generate a strong password" one tap away

OTP (verification step after submit):
- Modelled as one string, not six independent values
- Paste distributes across all boxes, stripping non-digits
- Auto-advance per digit; backspace on an empty box jumps back and clears
- inputmode="numeric", autocomplete="one-time-code"
- Resend gated behind a visible 30s countdown
- Wrong code: shake, clear, refocus. Correct: boxes lock green with a check.

### Field states
All six designed:
- default: sunken fill, 1px border
- focus: 2px ring at 3:1+ contrast against the surface
- error: destructive border + icon + message below. Never border-colour alone.
- success: check icon inside the field, not a toast
- disabled: grayscale fill, not-allowed cursor
- loading: in-field spinner on async email-availability check, input blocked,
  aria-busy set

"Create account" stays ENABLED. On click with invalid fields: flag each, move
focus to the first, announce "3 fields need attention" in reachable text.
A disabled submit would drop out of the tab order and its explanatory tooltip
could never fire.
```

## Example 2 — Settings page

**Before:** one flat list of 22 rows in config-key order, a single Save button at the
bottom, a "Delete account" button styled identically to Save, and an autosave pill that
reads "Saved" immediately on every keystroke.

**After:**

```
## Form spec — Workspace settings

### Sections
Grouped by task, not by config key:
1. Workspace — name, slug, logo (upload system)
2. Notifications — email digest, product updates, mention alerts
3. Billing — plan, card (masked input system), invoices
4. Team — member list, invite, roles
5. Danger zone — bordered, labelled, at the bottom of the page

A flat list of 22 rows becomes 5 scannable sections the moment it mirrors user
intent instead of the data model.

Settings are searchable: power users never scroll, they search. One query beats
digging through nested sections.

### Disclosure
Advanced webhook and API settings collapsed behind "Advanced" in the Workspace
section — common path stays short, depth is one click away.

Accordion header is a real <button> with aria-expanded and aria-controls.
Panel animates via grid-template-rows 0fr → 1fr (height:auto cannot be
animated); the chevron shares the panel's timing curve so they move as one
unit. Multi-open — these are independent settings, not sequential steps.
Expanding a lower item anchors the tapped header so the list does not jump.

### Apply model
Matched to blast radius:
- Notification toggles → commit instantly, with a "Saved" confirmation. Low
  stakes, trivially reversible.
- Workspace name, slug, billing card → explicit Save / Cancel. Identity and
  money fields deserve a deliberate click.
- Delete workspace → typed confirmation of the workspace name, inside a
  bordered danger zone at the bottom. Geography is friction; the typed name
  is the gate.

Every changed value carries a modified indicator plus a per-setting reset, so
one override can be reverted without touching the rest.

### Defaults
All fields pre-filled from current values. No destructive option is on by
default: "Delete unused members after 90 days" ships unchecked.

### Autosave
The pill was lying. Status is now an explicit state machine:
typing → saving → saved | offline | error.

Writes debounce to one clean commit after ~800ms of typing silence, never per
keystroke. The pill reads "Saved" only when the write landed.

Offline: edits queue locally, a badge counts pending changes, and the queue
drains oldest-first on reconnect. Two tabs open on the same settings page
merge or warn — never last-write-wins in silence. Closing a tab with unsaved
changes triggers beforeunload.

### Progress
Single page, sectioned, sticky section nav. No stepper: settings are not a
sequence, and forcing one would block a user who only came to change a
notification preference.

### Input systems in use
Card number (masking): grouped four-by-four, brand detected from the leading
digit and shown inline, caret held after the typed character when a separator
is inserted, validated on blur not keystroke, paste stripped and reformatted,
stored raw without separators.
Logo (upload): drag-over answers with border + glow + copy shift, percent and
time remaining rather than a spinner, cancel available, inline retry that
keeps the file on failure, preview showing thumbnail/type/size.

### Field states
All six designed per field. Disabled and loading are visually distinct:
disabled is a grayscale fill with not-allowed cursor; loading spins in-field,
blocks input, holds focus, and sets aria-busy. Never opacity:0.5 for disabled.
```
