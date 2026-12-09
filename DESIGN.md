# DESIGN.md — Aadi

> Visual system for Aadi, a Philippine marketplace for spaces, vehicles, and local services.
> Values are consolidated from `resources/css/app.css`, `marketplace.css`, and the existing
> components. Anything not listed is an off-system value: add it under "Declared extensions"
> with a reason, or flag it. Do not adopt the ux-engine example tokens (blue SaaS palette).
>
> Structure follows the Design System Blueprint: foundations (colour, type, space, radius, shadow, motion,
> icons) → components → states → checklist. Each section pairs rules with an "Avoid" line.
> The blueprint's example colours are not used; the palette below is unchanged.

## 1. Colour

Teal is the brand and the primary action. Orange is a secondary accent for highlights only.
Red is reserved for destructive actions.

| Token | Value | Use |
|---|---|---|
| `--color-brand` / `aadi-teal-400` | `#1FA6A0` | Brand mark, links, selected states |
| `aadi-teal-500` / `600` | `#1A8F8A` / `#157873` | Hover and pressed primary |
| `--color-brand-dark` / `aadi-teal-800` | `#0B3A38` | Dark surfaces, strong text on light teal |
| `--color-brand-light` / `lighter` | `#C4ECEA` / `#E3F6F4` | Tinted backgrounds, selection |
| `--color-accent` / `aadi-orange-400` | `#F59E42` | Secondary highlight (never the primary action) |
| `--color-accent-deep` / `aadi-orange-500` | `#D9822B` | Accent hover, text on light |
| `--color-accent-light` / `aadi-orange-100` | `#FCE6CE` | Accent tint backgrounds |

Full 50–900 ramps exist for both hues in `app.css`; use ramp steps rather than new hexes.

Status is never colour alone: pair every status with an icon and a text label
(see the existing badge components in `resources/js/Components/Badges/`).

### Two layers: primitives and semantic tokens

- **Primitives** are the teal and orange ramps above plus the neutral greens in `admin-theme.css`. Only the token files may reference them.
- **Semantic tokens** are what components read. Admin and account workspaces expose them as `--ds-*` in `resources/css/admin-theme.css`:

| Semantic role | Token | Light value |
|---|---|---|
| Canvas | `--ds-bg-page` | `#f3f6f5` |
| Surface | `--ds-bg-surface` / `--ds-bg-subtle` | `#fff` / `#f6faf9` |
| Border | `--ds-border` / `--ds-border-subtle` | `#dce7e4` / `#e7efec` |
| Text | `--ds-text-strong` / `--ds-text` / `--ds-text-muted` | `#0f2f2c` / `#183e3b` / `#586e6c` |
| Accent and focus | `--ds-accent` / `--ds-focus` | `#137671` |
| Success | `--ds-good` / `--ds-good-bg` | `#12744a` / `#e1f5ec` |
| Warning | `--ds-warn` / `--ds-warn-bg` | `#b45f12` / `#fdeadb` |
| Error | `--ds-danger` / `--ds-danger-bg` | `#d9625a` / `#fdeceb` |
| Info | `--ds-info` / `--ds-info-bg` | `#137671` / `#e3f6f4` |

Rules:
- Components use semantic tokens only: no hex values inside a component.
- Accent has one meaning (active, selected, primary action) and appears once per screen as the main call to action.
- Contrast: body text at least 4.5:1, large text and icons at least 3:1, in both themes.

**Avoid:** a new hex in a component; teal used for decoration; orange as the primary action.

## 2. Type

Single family: **Quicksand** (variable), falling back to Figtree then the system stack (`--font-sans`).

| Token | Size | Use |
|---|---|---|
| `--aadi-text-small` | 0.8125rem | Metadata, helper text, badges |
| `--aadi-text-body` | 0.9375rem | Body and UI default |
| `--aadi-text-subheading` | 1rem | Card and section subtitles |
| `--aadi-text-heading` | 1.25rem | Section headings |
| `--aadi-text-page-title` | clamp(1.75rem, 3vw, 2.125rem) | Page title |

Prices and counts use tabular numerals.

Rules:
- Six to eight sizes at most, one family, plus a mono for code and IDs only.
- Leading follows size: tight for headings (1.1–1.3), 1.5–1.6 for body.
- Lines run 45–75 characters. Caption/overline style is 12px, weight 600, uppercase.
- Target scale for new work (size / line-height / weight): Display 44/1.05/700, H1 32/1.1/700, H2 24/1.2/700, H3 19/1.3/600, Body 16/1.6/400, Small 14/1.5/400, Caption 12/1.4/600. Available as `--ds-type-display|h1|h2|h3|body|small|caption` (font shorthands) and `--ds-measure` (75ch).
- Two tiers: reading content (public pages, descriptions, long copy) uses the type roles with 16px body. Dense admin and account UI keeps the compact `--ds-text-xs…title` scale (11–24px) and 13px controls by decision; never mix tiers inside one component.

**Avoid:** near-identical sizes (15, 15.5, 16px); a third family; weight used instead of hierarchy.

## 3. Space and layout

- 4px base scale: `space-1` 4, `space-2` 8, `space-3` 12, `space-4` 16, `space-6` 24, `space-8` 32, `space-12` 48, `space-16` 64. Tokens: `--ds-space-1…7` = 4, 8, 12, 16, 24, 32, 48.
- Proximity: related items sit closer than unrelated ones (e.g. 12px inside a group, 28px between groups).
- Grid: 12 columns on desktop, 4 on mobile; 16–24px gutters; 24–48px outer margins.
- Spacing roles: `--ds-gap-icon` 4 (icon to label), `--ds-gap-control` 8 (inside a control), `--ds-gap-field` 12 (between related fields), `--ds-pad-card` 16, `--ds-gap-group` 24, `--ds-gap-block` 32, `--ds-gap-section` 48. Use tokens, not eyeballed values like 13px or 22px.
- Disabled controls must say why (adjacent helper text or title) or stay enabled and explain on press. Every component defines default, hover, focus, pressed, disabled and loading.
- Control height (buttons, text inputs, selects, file pickers all share it): `--ds-control-h-sm` 32px, `--ds-control-h` 40px (default), `--ds-control-h-lg` 44px. Horizontal padding `--ds-control-px` 16px (12px for sm), label 13px/700 (12px for sm), radius `--ds-radius-md`. Pages must use these tokens or the `.button`/`.button-sm`/`.button-lg` classes, never their own height or padding. `input[type=file]::file-selector-button` follows the same recipe.
- Type scale: `--ds-text-xs` 11, `-sm` 12, `-base` 13, `-lg` 16, `-title` 24. Form text is 13px on desktop; on touch (`pointer:coarse`) fields use 16px to prevent iOS zoom.
- Touch: on touch devices every tappable element is at least 44px tall (controls step up to `--ds-control-h-lg`); on desktop pointers the 40px default applies. A 20px icon still gets a 44px hit area.
- Profile, Feed, and listing sections share one centred column so edges align.
- Mobile first: the bottom navigation (Map, Saved, Inbox, Feed, Manage) must never cover content;
  no horizontal overflow at 360px.
- Prefer icons over text buttons for secondary actions; every icon-only control needs an `aria-label`.

## 4. Border radius

Observed scale: 8px (controls), 10–12px (cards, inputs), 16px (large cards, dialogs), 20px (hero surfaces).
Nested elements use a smaller radius than their parent (outer = inner + inset).
Admin tokens: `--ds-radius-xl` 16, `lg` 12, `md` 8, `sm` 6. Pills (999px) for chips and segmented controls; thumbnails use 6px.

**Avoid:** eyeballed values (13px spacing, 7px radius) and equal radii on nested surfaces.

## 5. Shadow

Flat by default. Elevation comes from borders and tint; shadows are reserved for floating surfaces
(menus, dialogs, toasts) and stay soft and teal-tinted (e.g. `0 2px 7px #183d362f`).

## 6. Motion

| Rule | Value |
|---|---|
| Easing | `cubic-bezier(.23, 1, .32, 1)` (strong ease-out). Never ease-in |
| Press/hover | 150–160ms; buttons scale to 0.97 on `:active` |
| Menus, popovers | 150–250ms, origin from the trigger |
| Dialogs, toasts | 200–400ms, exit faster than enter |
| Properties | `transform`, `opacity`, colour only; never `transition: all` |
| Hover effects | Gated behind `@media (hover: hover) and (pointer: fine)` |
| Reduced motion | Under `prefers-reduced-motion`, drop movement and keep opacity |
| Durations | 100ms toggle/hover, 150ms colour, 200ms press/tooltip, 300ms dropdown/modal, 400ms sheet/page, 700ms one hero entrance only |
| Easing roles | Enter: ease-out (`--ds-ease`). Move on screen: `cubic-bezier(.65, 0, .35, 1)`. Leave: faster than enter |

User-triggered motion stays under 300ms except sheets and pages.

**Avoid:** a bouncy spring on every hover; animating keyboard-driven actions.

## Icons

- One library and one stroke weight (1.5 or 2px) on a 24px grid; never mix round and square caps.
- Sizes: 16 inline, 20 buttons and inputs, 24 navigation, 32 empty states.
- Icons use `currentColor`. Label any non-universal icon.

**Avoid:** icon-only buttons for rare actions.

## 7. Components

- **Actions:** one primary (teal) action per view. Destructive actions use a confirmation dialog, never `confirm()`.
- **Post and listing menus:** a single `...` menu at the upper right. Owner-only actions (Close, Delete)
  appear only for the owner; Copy link and Find similar appear for everyone.
- **Toasts:** shared toast component; replaceable and dismissible, not stacked indefinitely.
- **Empty states:** every list has a designed empty state with a next step; loading uses skeletons.
- **Badges:** verification badges describe the provider role, not individual listings.
- **Variants** are named by intent: Primary, Secondary, Ghost, Delete (destructive), in Small and Large.
- **States:** every interactive component defines default, hover, focus, pressed, disabled, and loading.
  Inputs define default, focus, error (with a helpful message), and disabled (with a reason).
- **Shared controls:** search, filters, tabs, dialogs, and drawers use the shared admin components so radius, padding, and type match across pages.
- **Marketplace listing cards:** `ListingCard` has a keyboard-accessible preview trigger and, in map results, a separate icon-only comparison control. Show photos, title, location, availability and rate; use `ListingImage`'s labelled category illustration if a photo is missing or fails. Preview map and directions icons minimize the preview into a nonmodal left-side panel on the existing map. Saved-list removal stays in the preview. Map results retain their compact horizontal layout.

### UI states

| State | Rule |
|---|---|
| Loading | Skeletons for content; spinners only for user-triggered actions |
| Empty | Say why it is empty and offer a next action; first use differs from filtered no-results |
| Error | Name what happened and how to recover; keep the user's input |
| Success | Confirm in place, with undo where possible, instead of "Are you sure?" |
| Partial / offline | Show what loaded, flag what did not, and offer retry |

**Avoid:** "Something went wrong."; a disabled button with no reason.

## System states

Use the shared pieces in `resources/js/Components/State/` and `resources/css/states.css`; never hand-roll these.

| State | Use | Notes |
|---|---|---|
| Empty, no results, error, denied, success, not found, offline | `StatePanel` (`kind`) | Say what happened and offer one next action. No-results echoes the query and offers Clear filters. |
| Loading | `StateSkeleton` (`list`, `card`, `detail`) | Pulse, no gradients. Spinners (`.state-spinner`) only for actions the user just triggered. |
| No internet, slow network | `NetworkBanner` | Offline bar, "Back online", "Taking longer than usual" after 4s, percent bar for uploads, top progress bar on every visit. |
| Session expired | `SessionExpired` | Opens on 401/419; signs in again in place, keeping the page and unsaved forms. |
| Form validation | `FieldError`, `FormSummary`, `[aria-invalid=true]` | Red (`--ds-error`) border, icon and message under the field; the summary takes focus and links to each field. |
| Server errors | `Pages/Error.vue` | 403, 404, 429, 500, 503 with Try again or Go back. |
## 8. Voice

Plain, warm, and local. Short sentences; say what happened and what to do next.
No hype, no emoji in UI copy. Currency is shown as `₱` with thousands separators.

## 9. Declared extensions

None yet.

## 10. Dark mode

Supported in the admin and account workspaces through `[data-theme="dark"]` overrides of the `--ds-*`
tokens in `admin-theme.css`. Account pages are `themeable` by default (`AccountLayout`); their shared
primitives (buttons, fields, panels, tabs, headings) live in `account-ui.css`, which maps legacy vars to `--ds-*`.
New account components must use `--ds-*` tokens, not hex.
The public marketplace (landing, map, feed, profiles, legal) is themeable too: `.marketplace` shares the tokens and `resources/css/public-ui.css` holds its dark overrides, with a toggle in the header. Auth pages (`GuestLayout`) are still light only. Dark values are overrides of the same semantic tokens, never new component colours.

## Checklist

- **Foundations:** colours via semantic tokens; type from the scale; spacing on the 4px scale; icons from one set; motion from the duration table.
- **Components:** named variants; all six states; 44px touch targets; focus visible.
- **States:** loading, empty, error, success, partial, and offline are designed.
- **Motion:** under 300ms for user-triggered; reduced motion honoured.
- **Docs:** each shared component has usage notes and copy-paste code, and one owner approves token changes.

## Maintenance

Update this file when a token changes in `resources/css/app.css`. Flag drift instead of patching around it.
