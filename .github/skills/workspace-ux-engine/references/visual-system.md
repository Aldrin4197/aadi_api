# Visual system

Use these rules with the repository's own tokens. Values below are examples unless stated otherwise.

## Concentric corners

When an inner surface is inset equally from both edges of the same corner, derive the outer radius:

`outer radius = inner radius + inset`

Apply this to buttons inside cards, inset images, and panels inside shells.

- Example: a 24px card radius minus a 20px button radius gives a 4px inset. These numbers are an example, not global tokens.
- Measure the inset between the two edges that define the curves, not from the layout box.
- If a 1px CSS border takes part in layout, the outer-edge-to-child-edge inset is border plus padding. For a 4px inset, use 3px padding.
- If the stroke does not affect layout (for example an outline, inset box-shadow, or `box-sizing` that excludes it), use 4px padding.
- When a measurement is requested, check the rendered geometry (computed styles and bounding boxes), not only the CSS.

## Spacing

- Reuse one spacing scale. Group related items with smaller gaps and separate sections with larger gaps.
- Start each screen with a small set of recurring distances.
- A 4px base and an 8px alignment check are starting points for a new system. Follow the existing scale if one exists.
- Size padding to the type, density, and interaction target.

## Typography

- Compare typefaces using the same real screen and content.
- Check dense rows, long labels, numeric columns, fallback fonts, and glyph coverage.
- Use a small, role-based type scale.
- Verify the chosen font actually loads and is licensed for the intended distribution.

## Entity cards

- Give each card one subject and a clear primary action or destination.
- If opening is its only action, the card can be a link.
- Give additional actions independent controls with valid semantics; do not nest interactive elements inside a link.
- Group related internal details with headings, rows, or dividers.
- Keep media aspect ratios consistent across comparable cards.

## Tokens and elevation

- Use semantic tokens for background, surfaces, text, accent, feedback, spacing, type, radius, and elevation.
- Preserve each token's meaning across themes.
- Use shadows only on surfaces that genuinely float, such as menus and dialogs. Where needed, combine a tight contact shadow with a softer ambient shadow.

## Dashboards

Audit for:

- decorative gradients
- rainbow icon tiles
- equally weighted KPIs
- shadows on every panel

Prefer:

- a restrained accent, with semantic colors reserved for meaningful states
- numbers that are easy to scan, with emphasis on the metric tied to the user's main decision
- a unit, period, and meaningful comparison on each metric where relevant
- readable chart labels
- a visible distinction between missing data and zero
