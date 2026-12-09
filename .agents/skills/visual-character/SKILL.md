---
name: visual-character
description: "Forces one explicit decision per axis — type, colour, space, finish — so a UI looks like a chosen product instead of a model's default, then applies the lineup test."
triggers:
  explicit: ["use visual-character", "/restyle"]
  implicit: ["make it look good", "style this screen", "it looks generic", "give it character", "polish the UI", "make it feel premium"]
---

# Purpose

Every model has a statistically safest aesthetic, and UI that falls back on it reads as
AI-made: a gradient headline full of adjectives, a purple blob behind everything, two
identical buttons, three feature cards with an icon in a circle, and a system font stack
nobody chose.

None of that is a styling failure. It is an absence of decisions. Each element is the
default that survived because nobody picked an alternative.

This skill forces **one explicit decision per axis** — type, colour, space, finish — and
then runs the lineup test.

It deliberately ships with **no house style**. There is no recommended font, no default
accent, no preferred radius. If it had one, every product using this plugin would look
like the plugin. The decisions are yours; the discipline of making them is what this
skill enforces.

# Reasoning Protocol

Work the four axes in order. Each requires one stated answer with a reason. "Whatever
looks right" is not an answer, and neither is silence — an unmade decision is the defect.

## Axis 1 — Type

Name three faces, one job each:

| Slot | Requirement |
|---|---|
| **Display** | Headings and hero text. Carries personality. |
| **Body** | All running text and UI labels. Carries readability at density. |
| **Mono** | Code, IDs, API keys, and **all numeric table columns**. |

**A system font fallback is not a final answer.** `-apple-system, BlinkMacSystemFont,
"sans-serif"` is what ships when nobody chose. It is fine as a fallback *behind* a named
face; it is not the decision.

Then set a scale with fixed sizes and weights. Same size and same weight everywhere means
no hierarchy — a real scale separates heading from body at a glance. Weight builds
reading order without changing size: heavy (~800) for display headings, regular (~400)
for body, light (~300) for captions.

**Density is a type decision too.** Tighter text at 13px with 32px rows and letter
spacing pulled in by ~1% shows 14 items per viewport instead of 8. Density reads as
competence in tools people use all day; it reads as hostile in a marketing page. Decide
which product you are building.

**Numeric figures:** every numeric column sets `font-variant-numeric: tabular-nums` and
right-aligns, so digits sit on one grid and values are comparable at a glance.
Proportional, left-aligned numbers jitter.

## Axis 2 — Colour

Five roles, all from the palette, none invented per screen:

| Role | Decision to state |
|---|---|
| **Primary** | The one accent. Marks the one primary action. |
| **Surface** | Background values — how many levels, and what separates them |
| **Border** | The hairline that defines edges without building a second grid |
| **Text** | Primary, secondary, muted — each clearing its contrast threshold |
| **Destructive** | A separate budget, spent on destruction only |

**One accent, used sparingly.** Spend colour like currency. Keep the interface neutral
and reserve one accent for the single most important action — a rainbow flattens
everything into noise. A product that uses one colour twice (selected row and primary
button, nowhere else) instantly looks deliberate; seven colours collapse into the same
mush.

**Status is not colour.** Encode status with a grey icon plus a text label, and let
colour reinforce. Coloured pills for every status is how a UI acquires a palette it
cannot defend — and roughly 8% of users cannot distinguish red from green anyway.

**Contrast is a ratio, not a colour.** 4.5:1 for body text, 3:1 for large text and focus
rings. The same off-white reads crisp on a dark panel and disappears on a light one; the
background decides legibility, so check the pair. Most failures hide in "decorative"
muted grays — nav links, card labels, secondary headings routinely sit at 1.5–2:1.

**Red is a budget.** A red logout button cries wolf, and then the real delete looks
routine.

## Axis 3 — Space

One base unit — **4px or 8px** — and all spacing as multiples of it.

State which, and why. 4px suits dense tools where 8px would waste the viewport; 8px suits
products with generous margins and marketing surfaces.

Random gaps like 7px, 23px, or 11px read as sloppy; scale-based gaps read as deliberate.
Snapping everything to the scale is what makes consistency stop being a guess.

**Spacing groups the UI.** Close means related, far means separate — spacing alone groups
elements with no borders needed. Reach for space before reaching for a border; a border on
every group creates a second competing grid.

**Alignment is invisible when right and loud when wrong.** On a 4px grid: icons centred on
the text line, labels left, numbers and dates right, nothing centred by default.

## Axis 4 — Finish

One answer, applied consistently: **flat**, **subtle shadow**, or **strong shadow**.

Mixing is the failure. Flat cards beside strongly-shadowed ones make a UI look assembled
from parts rather than designed.

### Flat

Depth from **stacked surface values** instead of shadows: three background levels — base,
surface, raised — separated by a 1px border at roughly 8% white. Hover changes the
*surface value*, not the elevation. Flat surfaces look engineered.

### Subtle / strong shadow

Depth from **stacked shadows**, not one blur: a tight contact shadow (~`0 1px 3px`) that
anchors the element to the surface, a mid-distance shadow, and a wide soft spread. A
single flat drop shadow on every surface reads cheap — it is what makes an element look
pasted on rather than placed.

A subtle glow tinted to the brand accent adds a premium feel plain black shadows cannot,
and reinforces identity. Match the tint to the product context.

### Elevation is hierarchy

The more elevated an element, the more important it reads. Reserve the strongest
elevation for what matters most — which is why a premium tier looks lifted and a basic
one stays flat. Do not spend elevation decoratively.

### Radius is part of finish

One scale, radius scaling with element size: tooltips ~4px, inputs ~8px, cards ~12px,
modals ~16px, panels ~24px. Bigger surfaces earn bigger corners.

Nested corners follow math: **inner radius = outer radius − padding**. When the concentric
curves line up, a card reads as intentional instead of "off" — and off-scale, mismatched
corners are precisely what separates "something's wrong here" from polished.

Radius carries personality: small and sharp reads corporate, large and round reads
friendly. Pick the range that matches the tone and hold it.

### Hover and motion are part of finish

Hover feedback lands in about 80ms; transitions stay under 150ms, with no bounce or
overshoot. The UI answers before the gesture finishes.

A hover lift stays subtle — a few pixels of translate plus roughly 3% scale reads as
physical; more reads as cartoonish. Brightening the border on hover reinforces the lift.

Show the keyboard shortcut next to every action if the product has them. It signals that
the tool was built for people who live in it.

# The lineup test

The final gate. Ask:

> **Would a screenshot of this UI be recognisable among ten AI-generated UIs built from
> the same prompt?**

If no, iterate. Diagnose which axis is still a default rather than a decision.

Common tells that fail the test, and the fix for each:

| Tell | Why it reads as generated | Fix |
|---|---|---|
| **Gradient headline full of adjectives** | It sells adjectives because there is no product to name | Plain text stating what it does and for whom: an outcome in the headline, the audience in the subtitle |
| **Purple blob behind everything** | A gradient smear added because the page needs energy from somewhere | Neutral background; the only colour on the product screenshot and one primary button |
| **Two equal buttons side by side** | It splits the click down the middle | One primary button; the second becomes a text link with an arrow — weight moves from 50/50 to roughly 90/10 |
| **Fake social proof** | A number nobody can check above logos nobody recognises | One quote: a name, a role, and a result with a unit |
| **Three feature cards, icon in a circle, one word each** | It appears on every generated page | One product screenshot with three annotations pointing at real UI elements |

The underlying rule for all five: **a generated UI decorates because it has nothing
concrete to show.** Swap each decoration for the product itself and the AI look
disappears.

# Rules

**V1.** One explicit decision per axis, each with a stated reason. An unmade decision is
a defect, not a neutral outcome.

**V2.** Three type faces named: display, body, mono. A system font stack is never the
final answer.

**V3.** Type has a scale with distinct sizes and weights. Uniform size and weight is
rejected — it produces no hierarchy.

**V4.** Five colour roles filled from one palette: primary, surface, border, text,
destructive. No colour is invented per screen.

**V5.** One accent colour, marking one action. Everything else is neutral.

**V6.** Status is never carried by colour alone — icon plus text label, colour
reinforcing.

**V7.** All text/background pairs clear 4.5:1 (body) or 3:1 (large text, focus rings).

**V8.** One spacing base unit, 4px or 8px, every value a multiple of it.

**V9.** Spacing groups before borders do.

**V10.** One finish answer — flat, subtle shadow, or strong shadow — applied
consistently. Mixed finishes are rejected.

**V11.** Depth comes from stacked shadows or stacked surface values, never a single flat
drop shadow.

**V12.** One radius scale; nested corners follow inner = outer − padding.

**V13.** Numeric columns use tabular figures, right-aligned.

**V14.** The lineup test is run last. If the UI would not be recognisable, the failing
axis is named and iterated — the skill does not pass it on the first attempt by default.

**V15.** This skill recommends no house style. It must not impose one. Every concrete
value comes from the project's `DESIGN.md`, or from a decision the user makes here.

**V16.** Where `DESIGN.md` exists, it is binding. This skill's job on such a project is to
check that the four axes were actually *decided* rather than inherited, and to flag the
screens that drifted from them.

# Output Format

```
## Visual character — [screen or product]

### Axis decisions
Type:     display [face], body [face], mono [face]
          scale: [sizes/weights] — reason: [...]
          density: [compact | comfortable] — reason: [...]
Colour:   primary [# / token] — the one action it marks: [...]
          surface: [n levels] — separated by [border value | shadow]
          border: [token]
          text: primary [ratio], secondary [ratio], muted [ratio]
          destructive: [token] — spent on: [...]
Space:    base unit [4|8]px — reason: [...]
          grouping: [what spacing separates, before any border]
Finish:   [flat | subtle shadow | strong shadow] — reason: [...]
          radius scale: [values] — personality: [corporate | friendly]
          hover: [ms], transitions: [ms], overshoot: [none | reason]

### Defaults detected
[axis]: [what was inherited rather than chosen] → [the decision that replaces it]

### Lineup test
Recognisable among 10 AI-generated UIs for this prompt? [yes | no]
[if no: which axis still reads as default, and the specific iteration]
```

# Examples

## Example 1 — A screen that fails the lineup test

**Before:** a SaaS landing page with `font-family: -apple-system, sans-serif`, a
gradient headline reading "Supercharge your workflow with seamless AI-powered
productivity", a purple radial blob behind the hero, "Get started" and "Learn more" as
identical filled buttons side by side, "Trusted by 10,000+ teams" above five grey logos,
three feature cards labelled Fast / Secure / Easy with an icon in a circle each, `p-6` on
some cards and `p-[22px]` on others, `rounded-xl` on cards and `rounded-md` on the inputs
inside them, and `shadow-lg` on the cards while the nav is flat.

**Skill response:**

```
## Visual character — landing page

### Defaults detected
Type:     system font stack, one size, one weight. Nothing was chosen.
Colour:   purple blob plus gradient headline plus blue buttons — three accents
          competing, so none of them marks anything.
Space:    24px and 22px mixed on sibling cards. No base unit in evidence.
Finish:   shadow-lg cards against a flat nav. Mixed, so neither reads as a
          decision.

### Lineup test
Recognisable among 10 AI-generated UIs for this prompt? NO.

Five tells present, all five diagnostic:
1. Gradient headline of adjectives — it is selling adjectives because there is
   no product to name.
2. Purple blob — energy imported because the page has none of its own.
3. Two equal buttons — the click is split 50/50, so nothing is primary.
4. Fake social proof — an unverifiable number above unrecognised logos.
5. Three feature cards, icon-in-circle, one word each.

Every one follows the same rule: the page decorates because it has nothing
concrete to show.

### Iteration
Type:     Choose three faces. For a developer tool: Space Grotesk display,
          Inter body, JetBrains Mono for the code visible in the product
          screenshot. Scale 48/18/15 with weights 700/400/400 — the headline
          at 48 is ~3× the 15px body, so the eye lands there first.
          Density: comfortable — this is a marketing surface, not a tool.
Colour:   One accent. Drop the gradient and the blob. Neutral surface
          (#FFFFFF on #F7F8FA page), a single accent reserved for the primary
          button and the product screenshot's active element. Destructive:
          unused on this page — do not introduce it.
Space:    Base unit 8px. 24px and 22px both become --space-6 (24px). The
          hero carries --space-8 (64px) vertical rhythm; feature sections
          --space-7 (48px). The extra space is what marks the hero as the
          entry point.
Finish:   Subtle shadow throughout, or flat throughout — pick one. For flat:
          three surface values with a 1px border at 8% opacity, cards on
          `surface` against a `base` page, nav on `base`. Hover changes the
          surface value, not the elevation.
          Radius: cards 12px, inputs inside them 12 − 24 padding → clamp to
          4px on the scale so corners stay concentric. Sharp and small: this
          is a developer tool, so corporate reads as competent.
          Hover 80ms, transitions under 150ms, no overshoot.

Then replace the decoration with the product:
- Headline: "Close the month in one afternoon." Subtitle: "Bookkeeping for
  small teams, without the spreadsheet." An outcome and an audience, no
  adjectives.
- Delete the blob. The only colour goes on the primary button and one element
  inside the product screenshot.
- One primary button, "Start free". "See how it works" becomes a text link
  with an arrow — weight moves to roughly 90/10.
- Replace the logo row with one quote: a name, a role, and a result with a
  unit — "Month-end close went from a week to three hours." — Maria Chen,
  Controller, 12-person studio.
- Replace the three cards with one product screenshot and three annotations
  pointing at real UI elements.

### Lineup test (after iteration)
Recognisable? YES — the type pairing, the single accent on a neutral field, the
flat surface-value depth, and a real screenshot where the decoration was are
all choices this prompt would not default to.
```

## Example 2 — A dense internal tool that passes

**Before:** an issue tracker already using 13px text, 32px rows, −1% letter spacing, one
indigo used on the selected row and the primary button and nowhere else, grey status
icons rather than coloured pills, three stacked surface values with 1px borders at 8%
white and no shadows, a 4px grid, labels left and numbers right with tabular figures,
keyboard shortcuts printed beside every action, hover feedback at 80ms and transitions
under 150ms with no bounce.

**Skill response:**

```
## Visual character — issue tracker

### Axis decisions
Type:     display Inter 600, body Inter 400 at 13px, mono JetBrains Mono for
          IDs and counts. Letter spacing −1%.
          Density: compact — reason: this is a tool used all day, and 32px rows
          put 14 issues in a viewport instead of 8. Density reads as
          competence here.
Colour:   primary indigo, used exactly twice — selected row and primary
          button. Surface: three stacked values. Border: 1px at 8% white.
          Text: primary 14.8:1, secondary 6.2:1, muted 4.6:1 — all clear 4.5:1.
          Destructive: defined, spent on delete only.
          Status is a grey icon, not a coloured pill.
Space:    base unit 4px. Spacing groups before borders: related fields at 8px,
          sections at 24px. Labels left, numbers and dates right, icons
          centred on the text line, nothing centred by default.
Finish:   flat — depth from three stacked surface values plus a hairline
          border. Hover changes the surface value, not the elevation.
          Radius 4/6/8; nested corners derive inner = outer − padding.
          Hover 80ms, transitions under 150ms, no bounce or overshoot.
          Shortcuts printed beside every action.

### Defaults detected
None. Every axis carries a decision with a reason attached.

### Lineup test
Recognisable among 10 AI-generated UIs for this prompt? YES.

The generated default for an issue tracker is a card-based layout with coloured
status pills, drop shadows on every surface, and a system font at 14px. This
is flat, dense, single-accent, and monospaced where numbers live — four
decisions a default does not make.
```
