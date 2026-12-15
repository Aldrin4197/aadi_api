# DESIGN.md — Aadi

<!-- impeccable:design-map -->
Map: resources/css/app.css
Map: resources/js/Components/Badges/
Map: resources/css/admin-theme.css
Map: ...
Map: resources/js/Components/State/
Map: resources/css/states.css
Map: resources/css/public-ui.css
Full: .impeccable/design-full.md (read a section when you need its detail)

## Colors

Use the semantic `--ds-*` roles in `resources/css/admin-theme.css` for themeable
account, admin, and marketplace surfaces. The teal and orange ramps in
`resources/css/app.css` are brand primitives; the starter colors in
`DESIGN (1).md` are examples, not Aadi's palette.

| Role | Token | Light | Dark |
|---|---|---|---|
| Page / surface / subtle surface | `--ds-bg-page` / `--ds-bg-surface` / `--ds-bg-subtle` | `#f3f6f5` / `#fff` / `#f6faf9` | `#0a0c0f` / `#111419` / `#171b21` |
| Text / strong / muted | `--ds-text` / `--ds-text-strong` / `--ds-text-muted` | `#183e3b` / `#0f2f2c` / `#586e6c` | `#e6e9ed` / `#f6f7f9` / `#98a0ab` |
| Border | `--ds-border` | `#dce7e4` | `#232830` |
| Accent / focus | `--ds-accent` / `--ds-focus` | `#137671` / `#137671` | `#36cfc4` / `#5fd8cf` |
| Selected fill / text | `--ds-bg-selected` / `--ds-text-on-selected` | `#103f3b` / `#fff` | `#272c34` / `#f6f7f9` |
| Danger text / surface | `--ds-danger-text` / `--ds-danger-bg` | `#a8352d` / `#fdeceb` | `#f0867f` / `#351a19` |

Use teal for meaningful actions and selection, orange for secondary highlights,
and danger colors for destructive actions or errors. Pair status colors with
text or icons; badges use solid theme-aware colors rather than gradients.
Check actual foreground/background pairs in both themes and interaction states:
aim for at least 4.5:1 for ordinary text and 3:1 for large text and meaningful
control boundaries. Do not assume white text is legible on a bright teal fill.

## Typography

Use the shared 1.2 modular scale in `resources/css/app.css`: 13px caption (one step below body, rounded), 16px body, 19px subheading, 23px heading, 28px section heading, 33px title, and 40px and 48px display. Values are rounded and expressed in rem, assuming a 16px browser default. Existing `--aadi-text-*`, `--ds-*`, and Tailwind text-size roles map to this scale.

Use 400–500 for body text, 600 for labels and subheadings, and 700 for headings and primary emphasis. Body copy uses approximately 1.5 line-height; headings use 1.2–1.3 and large display text around 1.1. Use normal tracking for body, slight positive tracking for uppercase labels, and slight negative tracking for large headings. Limit long-form prose to approximately 45–75 characters per line where the layout allows. Marketing headlines may exceed the scale; decorative glyphs are not typography levels.

## Components

- **Buttons:** Reuse `.button` in account pages and `.btn` in admin. The shared
  secondary control uses a surface fill and border; primary uses selected fill
  and on-selected text; destructive uses danger roles. Default height is 40px,
  radius 8px, with 44px targets for touch. Name actions clearly, show progress,
  prevent duplicate submissions, and provide visible keyboard focus. Existing
  authentication and profile button wrappers share `BaseButton.vue` to preserve
  their legacy appearance and native button behavior; use workspace styles for
  new admin and account controls.
- **Fields:** Use the shared input background, border, 8px radius and focus
  outline. Keep labels visible, associate errors with fields, and retain other
  entries when validation fails. Touch inputs use at least 44px height and
  16px text.
- **Panels and cards:** Use theme surface and border tokens, 12px card or 16px
  account-panel radii, and restrained elevation. Keep reading order consistent;
  separate actions into individually accessible controls.
- **Tabs and navigation:** Use shared segmented workspace tabs, a visible active
  state, and 44px tab targets. Wrap tabs instead of horizontal scrolling on
  narrow screens. Mark the current destination and label icon-only controls.
- **Dialogs and states:** Use the shared dialog and state components. Name
  dialogs, manage and restore focus, and preserve drafts on recoverable errors.
  Modal backdrops retain the themed scrim and shared blur; provide usable empty,
  loading, and error states. For dialogs mounted only while open,
  `useMountedDialog` shares opening and scroll cleanup; callers still handle
  dismissal and any processing-specific guards.

See `resources/css/account-ui.css`, `resources/css/admin-ui.css`, and
`.impeccable/design-full.md` for the detailed component rules.

## Icons

Use `--aadi-icon-size` (20px) for functional UI icons, with a separate control hit area of at least 44px on touch devices. Logos, illustrations and large decorative emblems retain their own dimensions; small overlaid status marks may be sized to fit their host.

## Surface and separation refinement

Workspace surfaces use whitespace and alignment before borders. The shared
`--ds-bg-page`, `--ds-bg-surface`, `--ds-bg-subtle`, `--ds-bg-raised`, and
`--ds-bg-hover` roles establish page, surface, inset, elevated, and hover
hierarchy.

- Use `--ds-divider` for decorative horizontal row separation; it is lighter
  than a control boundary and is not a substitute for focus or validation.
- Use `--ds-control-border` for inputs and interactive controls. Its contrast
  is stronger than the decorative divider.
- Dashboards and settings use shared surfaces rather than one bordered box per
  metric or preference.
- Tables use spacing and horizontal row dividers, not vertical gridlines.
- Cards may use a flat surface. Selected cards use the accent or selected
  surface state, while floating menus and dialogs use elevation tokens.
- Nested radii keep the existing concentric relationship:
  `--ds-radius-lg` 12px for surfaces, `--ds-radius-md` 8px for controls.
- Elevation tokens: `--ds-shadow-popover` for menus and popovers,
  `--ds-shadow` for dialogs and the strongest floating surfaces.
