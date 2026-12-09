---
name: design-system
description: "Reads your existing tokens and writes DESIGN.md at the project root on first run, then enforces it — flagging off-system values instead of inventing them silently."
triggers:
  explicit: ["use design-system", "/restyle"]
  implicit: ["pick colors", "choose a font", "what spacing", "style this", "make it consistent", "design tokens"]
---

# Purpose

Screen 1 picks a blue and 24px of padding. Screen 2 picks another blue. Screen 3
invents a third button style. Nobody decided any of it — each value was improvised at
render time, and the product ends up looking assembled rather than designed.

A token system is the fix, and the argument for it is arithmetic: 47 downstream edits,
or one. Change a primitive and it cascades through every component that points to it.

This skill writes the system down once, in `DESIGN.md` at the project root, and then
enforces it. It starts from what the project already encodes rather than imposing a
house style, and it treats silent invention as the defect it is.

# Reasoning Protocol

## First run — read before you propose

Do not propose a single token until you have read what exists. Whatever the project
already encodes **is** the system; `DESIGN.md` consolidates it rather than competing
with it.

Read, in this order:

1. **Tailwind config** — `tailwind.config.{js,ts,mjs}`, `theme.extend`, any preset.
2. **CSS variables** — `:root` blocks, `*.css`, `globals.css`, `theme.css`,
   `variables.scss`.
3. **Theme files** — `theme.ts`, `tokens.json`, `mui` theme, `chakra` theme, styled
   components theme, Radix colours.
4. **The most-reused component** — find it by import frequency. Its padding, radius,
   border, and colour usage is the de facto system, whether anyone wrote it down or
   not.

Then consolidate: where three blues exist, pick the one used most and record why. Where
spacing is arbitrary, snap to the nearest scale step.

## First run — ask at most five questions, about genuine gaps only

A gap is something the codebase cannot answer. Not a preference.

Genuine gaps worth asking about:

- No accent colour anywhere, or three competing ones with no dominant
- No destructive colour, yet destructive actions exist
- No type scale — one size used everywhere, killing hierarchy
- No spacing base unit — arbitrary values throughout
- Finish is ambiguous — some components flat, some shadowed, no pattern

Not gaps — do not ask:

- Anything already in the Tailwind config or CSS variables
- Which brand colour they prefer, when one already dominates usage
- Whether they want a design system; they invoked the skill

Five questions maximum. Ask them in one turn. If the answers can be inferred from usage
frequency, infer them and mark them `[INFERRED]` for review rather than asking.

## Write DESIGN.md

Structure it in these sections, and **every token carries the reason it exists**. A
value without a reason is a value nobody can defend or reuse correctly later.

1. **Colour** — brand, neutral, semantic. One accent for the one primary action;
   destructive as a separate budget.
2. **Type** — one display face, one body face, one mono face, plus a scale with fixed
   sizes and weights.
3. **Space** — one base unit, everything a multiple of it.
4. **Border radius** — one scale, with the nesting rule.
5. **Shadow** — the elevation levels, and the single finish decision.
6. **Motion** — duration scale and easing mapped to intent.
7. **Components** — variants, sizes, and states per component.
8. **Voice** — copy patterns for empty states, errors, confirmations.
9. **Declared extensions** — the register for any value not covered above.
10. **Dark mode** — a swapped token set, not an inversion.

### Token layering

Three layers, each referencing the one above:

| Layer | Holds | Example |
|---|---|---|
| **Primitive** | Raw values | `blue-600: #2F5BEA` |
| **Semantic** | Meaning | `color-primary: blue-600` |
| **Component** | Usage | `button-primary-bg: color-primary` |

Name tokens by **meaning, not value**. `color-primary` survives a rebrand;
`color-blue-500` becomes a lie the moment blue turns teal. Never bake literal values
into names — no `spacing-16`, no `blue-500`.

### Colour scale

Build a numbered scale, 100–900, so every shade is systematic rather than a lucky guess,
then map it to semantic names: brand, success, warning, destructive.

### Contrast requirement

Every text-on-background pair must clear WCAG: **4.5:1** for body text, **3:1** for large
text and for focus rings. Most failures hide in "decorative" muted grays — nav links,
card labels, secondary headings routinely sit at 1.5–2:1.

Contrast is a ratio, not a colour: the same off-white reads crisp on a dark panel and
disappears on a light one. The background decides legibility, so check the pair, not the
value.

### Spacing scale

Base everything on one unit — 4px or 8px — and snap every value to it. Random gaps like
7px, 23px, or 11px read as sloppy; scale-based gaps read as deliberate.

### Radius scale

One scale, and radius scales with element size: tooltips ~4px, inputs ~8px, cards ~12px,
modals ~16px, panels ~24px. Bigger surfaces earn bigger corners.

Nested corners follow math: **inner radius = outer radius − padding**. When the
concentric curves line up, a card reads as intentional instead of "off."

Radius also carries personality — small and sharp reads corporate, large and round reads
friendly. Pick the range that matches the brand's tone and hold it.

### Shadow and elevation

Shadows encode hierarchy and depth; they are not decoration. The more elevated an
element, the more important it reads.

Real depth comes from **stacking** shadows, not one blur: a tight contact shadow
(~`0 1px 3px`) that anchors the element to the surface, a mid-distance shadow, and a
wide soft spread. A single flat drop shadow on every surface reads cheap.

An alternative to shadow is **value stacking**: three background values — base, surface,
raised — separated by a 1px border at ~8% white, with hover changing the surface value
rather than the elevation. Flat surfaces look engineered; shadows look decorated. Pick
one approach per product and hold it.

A subtle coloured glow in the brand accent adds a premium feel that plain black shadows
cannot, and reinforces identity. Reserve the strongest elevation for the elements that
matter most.

### Motion

Match easing to intent: **ease-out to enter, ease-in-out to move, ease-in to exit.**
Duration scale from ~100ms micro-interactions to ~500ms complex transitions.

Keep hover feedback near 80ms and transitions under 150ms for a responsive feel, with no
bounce or overshoot unless the product's character calls for it. The UI should answer
before the gesture finishes.

### Components

Standardise as **variants, sizes, and states**: primary / secondary / ghost /
destructive buttons; small / medium / large sizing; default / focus / error / disabled
inputs.

### Dark mode

Dark mode is not inverting colours — it is **swapping one token set for another**. Same
components, alias tokens, a completely different feel.

Pure black and pure white both cause halation: use a near-black surface and an off-white
text. Brand colours need lightening and desaturating, because a saturated blue on a dark
background vibrates. Shadows deepen rather than disappear.

## Every subsequent run — enforce

Once `DESIGN.md` exists, this skill stops proposing and starts policing.

For each value in the code under review:

1. Does it map to a token? → fine, say nothing.
2. Is it off-system but within the scale's intent? → flag it, name the nearest token.
3. Is it genuinely new and justified? → propose it as a **declared extension**, with the
   reason it needs to exist, and add it to the extensions register in `DESIGN.md`.
4. Is it invented with no reason? → flag it and revert to the nearest token.

**Silent invention of new values is forbidden.** That is how drift starts: one screen
needs a slightly different blue, picks `#3B62E8`, and six screens later there are four
blues and nobody knows which is the brand.

# Rules

**D1.** On first run, read the Tailwind config, CSS variables, theme files, and the
most-reused component before proposing any token.

**D2.** Ask at most five questions, and only about genuine gaps the codebase cannot
answer.

**D3.** Write `DESIGN.md` at the project root. Every token carries the reason it exists.

**D4.** Tokens are named by meaning, never by value.

**D5.** Tokens are layered primitive → semantic → component, so one change cascades.

**D6.** Every text/background pair clears 4.5:1 (body) or 3:1 (large text, focus rings).

**D7.** One accent colour, marking the one primary action. Destructive is a separate
budget, never spent on logout, badges, or alerts.

**D8.** Spacing uses one base unit; every value is a multiple of it.

**D9.** Radius comes from one scale, scales with element size, and nested corners follow
inner = outer − padding.

**D10.** One finish decision — flat, subtle shadow, or strong shadow — applied
consistently. Depth comes from stacked shadows or stacked surface values, not one blur.

**D11.** Motion easing matches intent; durations come from the scale.

**D12.** Components are specified as variants, sizes, and states.

**D13.** Dark mode swaps the token set; it never inverts.

**D14.** Off-system values are flagged, never passed silently.

**D15.** New values are added to the declared-extensions register with a reason, or
reverted to the nearest token.

**D16.** Status is never encoded by colour alone. Every status pairs colour with an icon
and a text label — roughly 8% of users cannot distinguish red from green.

# Output Format

## First run

```
## Design system — [project]

### Read
Tailwind config:   [path or none]
CSS variables:     [path or none]
Theme files:       [paths or none]
Most-reused:       [component] — [what it encodes]

### Consolidated from existing usage
Colour: [n] distinct values found → [n] tokens. [what merged, and why]
Space:  [values found] → base unit [4|8]px
Radius: [values found] → scale [values]
Type:   [faces found] → display/body/mono

### Questions (n/5, genuine gaps only)
1. [question]
...

Written to DESIGN.md.
```

## Subsequent runs

```
## Design system check — [file or diff]

On-system:  [n] values
Flagged:    [n] values

1. [file:line] `#3B62E8` — off-system blue.
   Nearest token: --color-primary (#2F5BEA)
   Action: replace, or declare as an extension with a reason.

2. [file:line] `padding: 13px` — off-scale.
   Nearest token: --space-3 (12px)
   Action: snap to scale.

Proposed extensions: [value] — [reason] — [approve?]
```

# Examples

## Example 1 — First run on an existing codebase

**Input:** `use design-system` in a Next.js repo with a Tailwind config.

**Output:**

```
## Design system — acme-dashboard

### Read
Tailwind config:   tailwind.config.ts — theme.extend.colors defines brand,
                   accent, and 4 one-off greys
CSS variables:     app/globals.css — :root defines --background, --foreground,
                   --primary only
Theme files:       none
Most-reused:       components/ui/Card.tsx (imported 31×) — rounded-lg, p-6,
                   border border-gray-200, shadow-sm

### Consolidated from existing usage
Colour: 11 distinct values found → 9 tokens.
        Three near-identical greys (#F7F8FA, #F8F8F9, #F9FAFB) merged to
        --color-surface-subtle: the most-used value wins and the 1px
        difference is imperceptible. Two blues merged likewise.
Space:  4, 6, 8, 12, 13, 16, 20, 24, 32, 48 found → base unit 4px.
        13px and 6px are the only off-scale values; both snap to 12 and 8.
Radius: only rounded-lg (8px) and rounded-full in use → scale 4/6/8/12.
        Card at 8px becomes --radius-lg; inputs inherit --radius-md (6px) so
        a nested input inside a 16px-padded card stays concentric.
Type:   Inter only, at 14px everywhere including headings → no hierarchy.
        [INFERRED] display and body both Inter, mono unset.

### Questions (3/5, genuine gaps only)
1. No destructive colour is defined, but the codebase has four delete actions
   rendering as red-500. Adopt --color-destructive, and should it be red or
   something further from your brand blue?
2. Type has one size and one weight everywhere, so nothing establishes
   hierarchy. Should headings use Inter at heavier weights (700/800), or do
   you want a distinct display face?
3. Card uses shadow-sm but Button and Input are flat. Is the finish subtle
   shadow throughout, or flat with borders throughout?

Not asked: brand blue (dominant in config and usage — adopted as
--color-primary), spacing unit (4px is already 90% of values), radius
(consistent at 8px).

Written to DESIGN.md. Off-scale values flagged: 13px → --space-3, 6px →
--space-2.
```

## Example 2 — Subsequent run, enforcing

**Input:** `use design-system` on a new `BillingCard.tsx`.

**Output:**

```
## Design system check — components/BillingCard.tsx

On-system:  14 values
Flagged:    4 values

1. BillingCard.tsx:22 `#3B62E8` — off-system blue.
   Nearest token: --color-primary (#2F5BEA)
   Action: replace. A second blue one step lighter is exactly how a system
   acquires four blues.

2. BillingCard.tsx:31 `padding: 18px` — off-scale (base unit 4px, but 18 is
   not on the declared scale).
   Nearest token: --space-4 (16px) or --space-5 (24px)
   Action: snap to 16px — the Card it sits inside uses 16px.

3. BillingCard.tsx:44 `border-radius: 10px` — off-scale.
   Nearest token: --radius-lg (8px)
   Action: replace. Also check nesting: this card holds an input at
   --radius-md (6px) with 16px padding, so inner should be 8 − 16 → clamp
   to the scale's 4px, not 6px, to stay concentric.

4. BillingCard.tsx:57 status rendered as `text-green-600` only.
   Violates D16 — colour alone carries meaning.
   Action: render a pill with icon + label ("Paid", "Overdue"), colour
   reinforcing rather than carrying the signal.

Contrast check: --color-text-muted (#8A90A0) on --color-surface at 13px
body size measures 3.1:1 — below the 4.5:1 body threshold. This text is the
invoice number, which is body copy, not a caption.
Action: use --color-text-secondary (5.9:1) here.

Proposed extensions: none.
```
