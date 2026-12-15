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
| `--aadi-type-caption` | 0.8125rem / 13px | Metadata, helper text, badges |
| `--aadi-type-body` | 1rem / 16px | Body, controls and subheadings |
| `--aadi-type-subheading` | 1.1875rem / 19px | Subheadings |
| `--aadi-type-heading` | 1.4375rem / 23px | Section headings |
| `--aadi-type-section` | 1.75rem / 28px | Major section headings |
| `--aadi-type-title` | 2.0625rem / 33px | Page titles |
| `--aadi-type-display` / `--aadi-type-display-large` | 2.5rem / 40px and 3rem / 48px | Display headlines |

Prices and counts use tabular numerals.

Rules:
- One 1.2 modular scale, rounded to whole pixels, with a 13px label step below the 16px base. Rem values scale with the browser's default font size.
- Leading follows size: tight for headings (1.1–1.3), 1.5–1.6 for body.
- Long-form lines run approximately 45–75 characters where the layout allows. Caption/overline style is 13px, weight 600; uppercase labels use positive tracking.
- Existing `--aadi-text-*`, `--ds-text-*`, `--ds-type-*` and Tailwind text utilities map to the shared scale; new CSS should use the `--aadi-type-*` roles.
- Exception: marketing display headlines may use larger fluid sizes. Decorative glyphs are artwork, not extra text levels.

**Avoid:** arbitrary additional text sizes; a third family; hierarchy relying on size alone.

## 3. Space and layout

- 4px base scale: `space-1` 4, `space-2` 8, `space-3` 12, `space-4` 16, `space-6` 24, `space-8` 32, `space-12` 48, `space-16` 64. Tokens: `--ds-space-1…7` = 4, 8, 12, 16, 24, 32, 48.
- Proximity: related items sit closer than unrelated ones (e.g. 12px inside a group, 28px between groups).
- Grid: 12 columns on desktop, 4 on mobile; 16–24px gutters; 24–48px outer margins.
- Spacing roles: `--ds-gap-icon` 4 (icon to label), `--ds-gap-control` 8 (inside a control), `--ds-gap-field` 12 (between related fields), `--ds-pad-card` 16, `--ds-gap-group` 24, `--ds-gap-block` 32, `--ds-gap-section` 48. Use tokens, not eyeballed values like 13px or 22px.
- Disabled controls must say why (adjacent helper text or title) or stay enabled and explain on press. Every component defines default, hover, focus, pressed, disabled and loading.
- Control height (buttons, text inputs, selects, file pickers all share it): `--ds-control-h-sm` 32px, `--ds-control-h` 40px (default), `--ds-control-h-lg` 44px. Horizontal padding `--ds-control-px` 16px (12px for sm), body-size labels, radius `--ds-radius-md`. Pages must use these tokens or the `.button`/`.button-sm`/`.button-lg` classes, never their own height or padding. `input[type=file]::file-selector-button` follows the same recipe.
- Form text uses the 16px body level, including on touch to prevent iOS zoom.
- Touch: on touch devices every tappable element is at least 44px tall (controls step up to `--ds-control-h-lg`); on desktop pointers the 40px default applies. A 20px icon still gets a 44px hit area.
- Profile, Feed, and listing sections share one centred column so edges align.
- Mobile first: the bottom navigation (Map, Saved, Inbox, Feed, Manage/More) floats above the safe area,
  with at least 44px touch targets. Reserve its height and bottom inset so it never covers content;
  no horizontal overflow at 360px.
- Prefer icons over text buttons for secondary actions; every icon-only control needs an `aria-label`.
- Modal backdrops retain their theme scrim and use the shared subtle backdrop blur; the scrim remains the fallback when blur is unsupported.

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

The mobile quick-navigation sheet uses a drag handle to dismiss; the handle also
closes on activation for keyboard and assistive-technology users.

**Avoid:** a bouncy spring on every hover; animating keyboard-driven actions.

## Icons

- One library and one stroke weight (1.5 or 2px) on a 24px grid; never mix round and square caps.
- Functional UI icons use `--aadi-icon-size` (20px); touch targets remain at least 44px. Logos, illustrations, decorative emblems and small overlaid status marks retain sizes appropriate to their purpose.
- Icons use `currentColor`. Label any non-universal icon.

**Avoid:** icon-only buttons for rare actions.

## 7. Components

- **Actions:** one primary (teal) action per view. Destructive actions use a confirmation dialog, never `confirm()`.
- **Post and listing menus:** a single `...` menu at the upper right. Owner-only actions (Close, Delete)
  appear only for the owner; Copy link and Find similar appear for everyone.
- **Toasts:** shared toast component; replaceable and dismissible, not stacked indefinitely.
- **Empty states:** every list has a designed empty state with a next step; loading uses skeletons.
- **Badges:** verification badges describe the provider role, not individual listings.
- **Badge colors:** use the active theme's solid surface, text and accent tokens; icons and their background must remain legible in both themes.
- **Tabs:** use the shared segmented treatment for workspace, inbox and admin sections; wrap options rather than introducing a horizontal scrollbar on narrow screens, with 44px targets.
- **Workspace headers:** keep page titles in the top bar without explanatory subtitles.
- **Admin dashboard:** keep queue links in separate panels and overview metrics visible in orderly, responsive groups, without nested cards. Show users and live listings in separate primary panels with larger figures; show views and engagement in smaller secondary panels without hierarchy labels.
- **Variants** are named by intent: Primary, Secondary, Ghost, Delete (destructive), in Small and Large.
- **States:** every interactive component defines default, hover, focus, pressed, disabled, and loading.
  Inputs define default, focus, error (with a helpful message), and disabled (with a reason).
- **Shared controls:** search, filters, tabs, dialogs, and drawers use the shared admin components so radius, padding, and type match across pages.
- **Marketplace listing cards:** `ListingCard` has a keyboard-accessible preview trigger and, in map results, a separate comparison checkbox. Show photos above the title, location, availability and rate; use `ListingImage`'s labelled category illustration if a photo is missing or fails. Selecting a map marker reveals and labels its matching card; comparison and map selections are highlighted. Preview map and directions icons minimize the preview into the nonmodal directions card on the existing map. Saved-list removal stays in the preview.
- **Explore card ratings and badges:** Show the actual community review average and count beside the title, or “No reviews yet”; place listing status icons at the top-right of the photo on a contrasting surface.
- **Listing comparison:** Use the shared modal and table tokens; put rate and availability first, keep row labels visible on desktop, and show labelled listing cards instead of horizontal scrolling on mobile. Preserve keyboard focus when a listing is removed.
- **Admin tables:** When the content area cannot accommodate a wide table, show each row as a compact labelled card with identity first, key status and actions readily visible, and the same sorting controls as desktop. Paginated tables grow with the page rather than scrolling internally. Preserve all fields, actions, and empty states.
- **Admin table filters:** Keep search, result counts, and reset accessible on narrow screens; disclose secondary filters with an expandable control that indicates active criteria. Keep validation messages visible when filters are collapsed.
- **Admin listing cards:** On narrow layouts, show the provider avatar, single-line truncated listing name, location, rate and relevant listing badges; an accessible more button opens the inspection dialog with the remaining details and full name. Use a responsive grid with a 20rem minimum card width so tablet layouts use their available space without crowding the controls.
- **Admin user cards:** Use the same responsive grid, avatar, single-line name and more button. Show email, listing total and applicable role badges; keep the full identity, verification, role statuses, counts, join date and listings link in the details dialog.
- **Listing inspection:** Keep photos, location, price, status, owner and actions visible. Disclose the description, specifications, coordinates and record metadata through “Show more details”.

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
