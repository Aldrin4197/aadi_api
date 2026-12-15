# Design system blueprint

Duplicate this file into each project. Complete the brief, replace the starter values that conflict with the product, and record exceptions beside the rule they change. Use one representative screen to test the choices before applying them elsewhere.

## Project brief

| Decision | Your project |
|---|---|
| Product and primary audience | [Who uses it, where, and on what device?] |
| Core task | [What should a person be able to finish?] |
| Visual character | [Three qualities, each with a visible consequence] |
| Density | [Comfortable or compact; name the screens that need each] |
| Identity | [Brand accent, type families, icon set, themes] |
| Representative screen | [Choose a screen with content, an action and a failure case] |
| Steward | [Owner, version and review date] |

Set a small shared token set before refining individual screens. Test the tokens on a second screen to see whether they carry across layouts.

## Color and emphasis

Define raw palette values once. Map them to roles; components reference the roles. This starter light theme is replaceable. For a dark theme, supply a second value for each role and review the same component states on both surfaces.

| Role | Starter | Use |
|---|---|---|
| Canvas / surface | #F5F6F8 / #FFFFFF | Page background / reading or editing area |
| Text / secondary text | #17212B / #475569 | Titles and body / supporting information |
| Action / on-action | #174EA6 / #FFFFFF | Primary button fill / its label |
| Focus | #174EA6 | Visible keyboard outline with a 2px offset |
| Control border | #64748B | Edge of an input on a light surface |
| Success / error | #166534 / #B42318 | Status text paired with a word or icon |
| Destructive action | #B42318 | An action that removes data; name what it removes |

Give the main task the strongest emphasis in its action group. Verify actual text/background pairs, including hover and validation states. Target at least 4.5:1 for normal text and 3:1 for large text and meaningful control boundaries.

### Contrast by role

Check each foreground against the surface directly behind it, including any opacity applied by the component. Body text, placeholders, captions, helper text and ordinary button labels need 4.5:1. Large text qualifies for 3:1 at 24 CSS px regular or about 18.67 CSS px bold. When a border identifies a field, measure it against the adjacent surface and aim for at least 3:1. Use spacing or font weight to give secondary text less emphasis while keeping it readable.

| Optional dark-theme role | Foreground | Background or fill | Measured contrast |
|---|---|---|---:|
| Body text | #F4F4F5 | #09090B | 18.10:1 |
| Supporting text | #A1A1AA | #09090B | 7.76:1 |
| Field outline | #71717A | #09090B | 4.12:1 |
| Label on accent button | #09090B | #2DD4BF | 10.69:1 |

**Figure 1. The same button label on two teal fills**

| Label | Button fill | Contrast | Ordinary label, 4.5:1 minimum |
|---|---|---:|---|
| White · #FFFFFF | Bright teal · #2DD4BF | 1.86:1 | Fails |
| Near-black · #09090B | Bright teal · #2DD4BF | 10.69:1 | Passes |
| White · #FFFFFF | Dark teal · #0F766E | 5.47:1 | Passes |

Two pairs show why roles matter. The field outline gray works for the control boundary but falls below the body-text threshold. A white label on the teal button measures just 1.86:1. Recheck each pair when the surface, fill or interaction state changes. Use the unrounded ratio for pass/fail decisions.

On dark surfaces, use a subtle edge when a shadow alone leaves the panel boundary unclear. Check secondary labels on the raised surface. Give supporting text an explicit theme color. For text over a photo, check the brightest area behind light lettering and adjust the scrim for legibility.

Use the accent to draw attention to meaningful details in the product preview. Give the primary action clear priority over the secondary link.

## Type, space and shape

Start with a system sans-serif family. Substitute a brand family after checking real names, numbers and long labels. Use tabular numerals when people compare values by column.

| Type role | Size / line height | Weight |
|---|---|---|
| Display | 44 / 48px | 700 |
| Page title | 32 / 38px | 700 |
| Section title | 24 / 30px | 600 |
| Component title | 20 / 26px | 600 |
| Body | 16 / 24px | 400 |
| Supporting text | 14 / 20px | 400 |
| Caption | 12 / 16px | 500 |

Implement type in rem units so user font preferences carry through. Choose a prose width using the line-length check below. Let headings wrap before reducing their size.

### Aadi Rental Marketplace typography

Use **DM Sans** across Spaces, Vehicles and Rakets. Use the rounded **1.20× scale** with a **16 px body**. Its 19 and 23 px steps distinguish a listing from a page heading while leaving room for prices, locations and actions beside a map. This project preset takes precedence over the starter type table for Aadi.

| Role | Size / line height at default scale | Weight | Aadi example |
|---|---|---:|---|
| Supporting label | 14 / 20 px | 500 | Location, price unit, map pin |
| Body and controls | 16 / 24 px | 400 body, 600 action | Description, search field, “Request viewing” |
| Listing title and price | 19 / 24 px | 600 title, 700 amount | Listing name and ₱1,500 per day |
| Section heading | 23 / 28 px | 600 | Available vehicles |
| Page heading | 28 / 34 px on mobile, 33 / 40 px on desktop | 700 | Explore spaces |
| Landing-page headline | 40 / 44 px on mobile, 48 / 53 px on desktop | 700 | Marketplace introduction |

The 14 px label is a deliberate compact exception. Use sentence case and default tracking for controls and listing text. Start at −0.02em for landing headlines. Keep the rental unit visible beside the amount and use tabular figures in comparison columns.

Aadi is a mobile-first progressive web app (PWA). Use the same CSS type roles in the browser and installed app. Set the family to `"DM Sans", system-ui, sans-serif`, keep the root size at 100%, and use rem sizes with unitless line heights. At a default 16 px root, listing titles use 1.1875rem and body text and search inputs use 1rem.

On phones, let long listing titles wrap and keep the peso amount and rental unit together. Give “Request viewing” its own row when space is tight. Size interactive controls to at least 44 × 44 CSS px and leave room below persistent navigation for the device safe area. On wider screens, show the map and list side by side when both fit. Keep listing text sized for the width of its panel.

Check Explore at 360 CSS px wide and at 200% browser zoom. In both browser and installed modes, open the search keyboard and confirm that the active field, price and primary action remain reachable.

### Modular typography options

The table above is the starter preset. To build a project hierarchy from a mathematical scale, select one of the following presets and map its steps to the project’s text roles. Record the choice in the brief. Calculate each step from the original base using `size = base × ratio^step` so rounding one step cannot affect the next.

| Preset | Sizes at a 16px base | Starting application |
|---|---|---|
| 1.20×, rounded once to whole pixels | 16, 19, 23, 28, 33, 40, 48 | A dashboard with several levels of heading. Try 19px for a component title, 28px for a section and 40px for the page. |
| 1.25×, fractional sizes | 12.8, 16, 20, 25, 31.25, 39.06, 48.83 | A page with a stronger jump between levels. The 12.8px step serves short labels, 16px serves body copy and 48.83px serves display text. |

Set line height as a unitless multiplier. Start at 1.5 for body copy, about 1.2–1.25 for headings and 1.1 for display text. Keep body letter spacing at zero. Try −0.02em on headings around 39px and above, and +0.05 to +0.06em on short uppercase labels. Check a two-line heading in the chosen font, including accents and descenders.

Aim for 45–75 characters per full line of prose when space permits. Start with 50–60ch and count several rendered lines in the project font. The CSS ch unit measures the width of its zero glyph, so a 50ch column can hold more than 50 letters. Let the column shrink naturally on mobile.

**Figure 2. Type size and line height on the 1.25× scale**

| Font size | 16 px | 20 px | 25 px | 31.25 px | 39.06 px | 48.83 px |
|---|---:|---:|---:|---:|---:|---:|
| Unitless line height | 1.5 | 1.4 | 1.3 | 1.25 | 1.15 | 1.1 |
| Line box, rounded to 0.1 px | 24 | 28 | 32.5 | 39.1 | 44.9 | 53.7 |

In the reference typeface, the 50ch column held 66–71 characters on full lines. The 90ch comparison reached 125. Use sample copy to measure the chosen project font.

Copy this example for the 1.25× preset. The rem values follow the reader’s root font size.

~~~css
:root {
  --type-label: 0.8rem;
  --type-body: 1rem;
  --type-component: 1.25rem;
  --type-subheading: 1.5625rem;
  --type-section: 1.953125rem;
  --type-page: 2.4414rem;
  --type-display: 3.0518rem;
}
.prose { max-inline-size: 50ch; font-size: var(--type-body); line-height: 1.5; }
.section-title { font-size: var(--type-section); line-height: 1.25; }
.display-title { font-size: var(--type-display); line-height: 1.1; letter-spacing: -0.02em; }
.caps-label { font-size: var(--type-label); letter-spacing: 0.05em; text-transform: uppercase; }
~~~

**Type weights.** Try regular (400) for metric labels and semibold (600) for values. Compare adjacent dashboard cards to check that the same role receives the same emphasis.

### Spacing scale

| Space | Typical relationship |
|---|---|
| 4 / 8px | Label to hint / icon to label |
| 12 / 16px | Related fields / card inset |
| 24 / 32px | Form groups / content blocks |
| 48 / 64px | Major sections / generous section padding |

Start with 8px corners on controls, 12px on panels and a full radius for pills. Use a border to group content and reserve a shadow for a floating surface. Give standalone touch controls a target of at least 44 × 44px.

### Spacing by relationship

Use the 4px scale above for padding and gaps. Start with 8px between a label and its field, 24px before the next field group, and 16px between peer list items. Repeat the same gap for the same relationship. Set gaps and edge padding on the parent so adding or removing a row preserves both outer insets.

~~~css
:root {
  --space-1: 4px;
  --space-2: 8px;
  --space-3: 12px;
  --space-4: 16px;
  --space-6: 24px;
  --space-8: 32px;
  --space-12: 48px;
  --space-16: 64px;
}
.stack { display: grid; gap: var(--space-4); padding: var(--space-6); }
.field-group { display: grid; gap: var(--space-2); }
.form-groups { display: grid; gap: var(--space-6); }
~~~

**Corner radii.** Assign radius tokens to recurring component roles and inspect the inner and outer corners of nested surfaces together.

**Figure 3. Spacing inside a padded stack**

| Arrangement | Top inset | Between items | Bottom inset |
|---|---:|---:|---:|
| Parent padding 24 px, parent gap 16 px | 24 px | 16 px | 24 px |
| Parent padding 24 px, each child has 16 px bottom margin inside the parent | 24 px | 16 px | 40 px |

In a form, use 8 px between a label and its field and 24 px before the next group. The larger gap shows which field each label belongs to.

### Media frames and crops

Use a square frame for avatars, 4:3 for card photos, and 16:9 for landscape heroes and video previews. Apply the ratio to the media region so card text can grow independently. Use one image ratio throughout each card grid.

Reserve the frame before loading. Include the source image’s intrinsic width and height in the HTML. Apply the following classes to the image element within a sized container.

~~~css
.media {
  display: block;
  width: 100%;
  height: auto;
  aspect-ratio: var(--media-ratio, 4 / 3);
  object-fit: cover;
  object-position: var(--focal-position, 50% 50%);
}
.media-avatar { --media-ratio: 1 / 1; }
.media-wide { --media-ratio: 16 / 9; }
~~~

Preview the tightest crop during asset selection. A centered square cut from a 16:9 photo retains the middle 56.25% of its width. A square cut from a 4:3 photo retains 75%. For a face near the left edge, try setting the image’s focal position to 30% 50%. Use contain when the entire asset carries meaning, such as a diagram with edge labels.

**Figure 4. Width removed by a centered square crop**

| Source at 900 px high | Left crop | Visible square | Right crop | Total width removed |
|---|---:|---:|---:|---:|
| 1600 × 900 (16:9) | 350 px | 900 × 900 px | 350 px | 43.75% |
| 1200 × 900 (4:3) | 150 px | 900 × 900 px | 150 px | 25% |

A 400 px wide 16:9 frame reserves 225 px of height before the image loads.

### Touch targets

| Context | Target size | Application |
|---|---|---|
| Native iOS | 44 × 44 pt | Starter hit area for standalone controls |
| Native Android | 48 × 48 dp | Starter hit area for standalone controls |
| Web and PWA | 44 × 44 CSS px | Blueprint default for touch controls |
| Web accessibility review | 24 × 24 CSS px | WCAG 2.2 AA, criterion 2.5.8, subject to exceptions including spacing and inline text |

For the spacing exception, center a 24 CSS px diameter circle on each undersized target’s bounding box. It must clear neighboring targets and the circles of other undersized targets. Check neighbors in every direction.

**Figure 5. Two 16 px targets on the same horizontal line**

| Clear gap | Distance between centers | Result for the two 24 px test circles |
|---:|---:|---|
| 4 px | 20 px | Overlap by 4 px |
| 10 px | 26 px | Clear each other by 2 px |

Center a 20px icon inside a 44px button to leave 12px of room per side. Apply hover and focus styles to the button. Keep hit areas distinct and use an 8px gap between neighboring icon buttons as a starting point. Full-width rows can share an edge.

~~~css
.icon-button {
  display: inline-grid;
  place-items: center;
  min-inline-size: 44px;
  min-block-size: 44px;
}
.icon-button > svg { width: 20px; height: 20px; }
.toolbar { display: flex; flex-wrap: wrap; gap: 8px; }
~~~

## Responsive layout

Align section edges to a shared page grid. Below 768px use four columns, 16px gutters and 16px minimum side margins. From 768px use twelve columns, 24px gutters and 24px minimum margins. Center the content at a maximum of 1200px. Apply full-width backgrounds to the enclosing section.

Use 6 + 6 for equal regions, 8 + 4 for main content and a side panel, or 4 + 4 + 4 for three peers. Choose reading order first so stacked regions make sense on a phone. Card lists use the width of their own region. At a 16px root size, three cards at 256px each plus two 24px gaps need 816px; an 800px panel fits two.

**Figure 7. Available width at three viewport sizes**

| Viewport | Side margins, each | Content | Tracks | Gutter | One track | Main + aside |
|---:|---:|---:|---:|---:|---:|---|
| 360 px | 16 px | 328 px | 4 | 16 px | 70 px | Stack at 328 px each |
| 768 px | 24 px | 720 px | 12 | 24 px | 38 px | 472 px + 24 px + 224 px |
| 1600 px | 200 px | 1200 px | 12 | 24 px | 78 px | 792 px + 24 px + 384 px |

Calculate one track as `(content width − total gutter width) / track count`. At the 1200 px cap, equal halves are 588 px each, and three equal panels are 384 px each. For a card collection inside the 792 px main region, two cards share the row at 384 px each. A third would take each below the 256 px minimum.

~~~css
.container {
  --edge: 16px;
  --gutter: 16px;
  --columns: 4;
  width: min(calc(100% - 2 * var(--edge)), 1200px);
  margin-inline: auto;
}
.page-grid {
  display: grid;
  grid-template-columns: repeat(var(--columns), minmax(0, 1fr));
  column-gap: var(--gutter);
}
.page-grid > * { grid-column: 1 / -1; min-width: 0; }
.cards {
  display: grid;
  gap: 24px;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 16rem), 1fr));
}
@media (min-width: 768px) {
  .container { --edge: 24px; --gutter: 24px; --columns: 12; }
  .page-grid > .main { grid-column: span 8; }
  .page-grid > .aside { grid-column: span 4; }
}
~~~

Apply container and page-grid to the same wrapper, place main and aside on its direct children, and nest cards inside the region containing the list.

Keep the bottom action above the device safe area. At 375 px, open the keyboard and test the main action with a long record name visible. For tables, preserve side-by-side columns when readers compare values. Use labeled cards when they inspect one record at a time.

## Components and patterns

For each reusable component, record its purpose, variants, content rules, interaction states and an example from the product. Review default, hover, keyboard focus, pressed, disabled and loading wherever those states apply.

| Component | Behavior to preserve across screens |
|---|---|
| Button | Use a verb and object. Keep the label visible during submission, indicate progress and prevent a second submission. Explain an unavailable action near the control. |
| Field | Keep its label visible after entry. Place format guidance beside it and connect error text to the field. Match the keyboard to the expected value. For touch forms, start with 44 px field height and 16 px input text. Wait until the user leaves an incomplete field before flagging it. Explain the correction beside the field, clear the error once resolved and preserve other entries. |
| Card | Give each card a descriptive title and consistent reading order. Test long titles and missing thumbnails. When it has multiple actions, give each its own focusable control and accessible name. |
| Navigation | Use persistent destination names, mark the current destination and preserve a logical keyboard order when the layout collapses. For mobile navigation with three to five frequent destinations, use a persistent bottom tab bar. Keep each destination within thumb reach. |
| Dialog | Name the dialog, place focus inside on open, keep keyboard navigation inside while modal and return focus to the triggering control on close. |
| Table | Label columns and align comparable numbers. In a narrow region, preserve row labels and let a wide table scroll within its own container. |

**Pattern example — editing a record.** Group related fields under a descriptive heading. Put Save beside the secondary action. While saving, retain field values and announce progress. If saving fails, keep the draft available and offer Retry. On success, confirm which record was updated.

### Navigation and search

**Toolbars.** Group actions by task. Keep three to five frequent tools visible, label unfamiliar icons, and put occasional actions under More. Reserve the accent for the primary action.

**Search.** Review the entire search interaction, including what people see before typing, while results load, and when a query returns no matches. Keep the query visible while results refresh and offer a clear action that restores the initial list.

**Command launchers.** Echo keystrokes immediately and keep selection stable while results update.

**Context menus.** Open the same actions through a visible menu button, right-click or keyboard. On dismissal, return focus to the invoking item.

**Tabs.** Switch through every tab and check that changes in label weight or panel content leave the tab controls in place.

### Form controls

**Selection controls.** Use a switch for an immediate setting, radios for mutually exclusive choices and checkboxes for independent selections.

**Password creation.** Show requirements before entry, support paste and password managers, and offer a labeled visibility toggle.

**Multi-step forms.** Show the current step, preserve entries when going back, and give people a chance to review before submitting.

**Date pickers.** Offer shortcuts for common dates alongside direct entry and calendar selection. Check how quickly someone can choose a distant date.

**AI input.** Exercise an empty prompt, a draft, generation in progress, a completed response and a failed request. Keep the draft recoverable.

### Button anatomy

| Part | Design decision |
|---|---|
| Focus ring | On keyboard focus, outline the full hit area. Check visibility against the surrounding surface and allow room for the outline at panel edges. |
| Label | Name the outcome with a verb and object, such as “Create workspace.” Check its contrast on each interactive fill. |
| Border | Use an edge when it helps identify the control. Keep border thickness stable across states so neighboring content stays aligned. |
| Fill | Assign the action’s semantic color and define its hover and pressed values. |
| Shadow | Add depth only when the component needs elevation. A flat button can use the label, fill and border to establish emphasis. |

### Settings panel

Group related preferences under a short heading. Put the setting name at the start of each row and align switches at the opposite edge. Give every switch a persistent label, keyboard operation and a visible focus indicator. Use thumb position as well as color to distinguish on from off.

Use consistent row padding and a larger gap between groups. Add a divider only where adjacent rows become hard to track. For billing history or similar records, use a separate heading, align dates and plan names to the start, and right-align amounts beneath their column heading. On a narrow screen, let long preference names wrap while keeping each switch beside its own label.

**Destructive settings.** Separate account removal from routine preferences. Name what will be removed and identify the account in the confirmation.

**Permissions.** Request a device permission when someone invokes the feature that needs it. Explain the immediate benefit and give them a way to continue if they decline.

### Analytics dashboard

Use this pattern when someone needs to answer three questions in order: How are we doing? What changed over time? Which records explain it? Choose a lead metric, comparison period, supporting measures and source records for the project before arranging panels.

| Region | Layout and behavior |
|---|---|
| Report heading | Put the subject and date range together. State whether a range control updates the whole report or only one chart. |
| Metric summary | Give the lead value the largest type. Keep its comparison period beside the change and its breakdown within the same panel. Stack related measures in a narrower neighboring column. Label percentage-point changes explicitly. |
| Trend | Give the chart the full content width below the summary. Use a sparkline beside the headline for a quick reading and a labeled time axis in the detailed chart. Identify the selected interval and provide a text summary of the trend. |
| Recent activity | Align record names and dates consistently. Right-align amounts using tabular numerals, with status in a separate labeled column. Keep column headings available so a row can be understood on its own. |

**Visual hierarchy.** The reference uses charcoal panels, a bright headline value and a small teal sparkline. To reuse the hierarchy in another theme, map these to the existing surface, primary-text and chart-series roles. Keep supporting metrics quieter through type size and placement while preserving legibility. A narrow navigation rail works when destinations are familiar; give each icon an accessible name and a visible focus state.

**Mobile adaptation.** Stack the lead metric, supporting measures, trend and records in that reading order. Allow the date and range controls to wrap. If a record table becomes too wide, use local horizontal scrolling or labeled rows that retain the amount and status. At 360px, check that a long record name and a large amount can both be read.

Check the lead metric, comparison period and chart against the same question using real values. Give the primary action a clear visual priority. If one chart fails, keep the totals visible and offer Retry in that panel. Label offline figures with their last update time.

**Figure 6. Dashboard layout at two viewport widths**

The dimensions below are a worked layout using the page grid and spacing tokens. The 8:4 summary split is a suggested starting point. Use the available report width after accounting for any navigation rail.

| Region | Wide report at the 1200 px content cap | 360 px phone with 16 px side margins |
|---|---|---|
| Report heading and date range | Share one 1200 px row | Use the 328 px content width. Let the date control move below the title. |
| Lead metric | First 8 of 12 columns, 792 px | First summary panel, 328 px |
| Supporting measures | Last 4 columns, 384 px, across a 24 px gutter | Follow the lead metric in a separate 328 px panel |
| Detailed trend | Span all 12 columns, 1200 px | Span all 4 columns, 328 px. Reduce tick density while keeping the time range visible. |
| Source records | Full-width table below the trend | Keep comparison columns in a locally scrollable table, or use labeled rows for single-record lookup. |

At the desktop cap, 11 gutters of 24 px leave 936 px for 12 tracks of 78 px each. An eight-track card includes seven internal gutters. Start with 24 px card padding on desktop and 16 px on the phone, leaving 296 px inside a mobile card before borders.

**Worked metric example (illustrative network data).** A headline of **374 connected clients** against **340 at the same time yesterday** gives a change of **+34 (+10%)**. Put the comparison beside the headline. Plot concurrent clients over the selected period and label the unit “clients.” Show the snapshot timestamp above a table of access points and their client counts so readers can trace the headline to its contributing records.

### Chart presentation

Start quantitative bars at zero so their lengths convey proportion. Give the series relevant to the question one accent color and label comparison series directly where space allows. When more than five lines compete for attention, try a sorted table for exact comparisons. Annotate an unusual peak at the data point with a verified event and date. For example, label a launch on the day it occurred and leave causal claims to the evidence.

### Working with records

**Bulk actions.** Show the selected count and distinguish the current page from all matching records before applying an action.

**Pagination.** Keep filters and sort order when moving between pages. When a filter reduces the result set, return to a valid page.

**User administration.** Choose columns that help an administrator identify the right person. Protect irreversible row actions and explain an empty user list.

**Billing screen.** Specify the primary action, invoice columns and loading, empty and error states together. The example pairs “Upgrade plan” with an invoice history showing date, amount and status.

**Checkout.** Show the purchase, amount and currency beside the payment action so the user can verify the charge.

**Week calendars.** Place simultaneous events side by side within their shared time slot. If another column would make titles unreadable, show an overflow count that opens the remaining events.

**Avatars.** Provide a stable fallback for missing photos and a readable name when the avatar identifies a person.

### Folder trees

Indent each level consistently and give expandable rows a disclosure indicator. Keep keyboard focus visible as users move through visible rows with Up and Down. Right opens a closed branch or moves to its first child when open. Left closes an open branch or moves to its parent. Expose expanded state on branches. Load large folders when opened and show progress within that branch so neighboring folders stay usable.

### Mobile bottom sheets

Use an order’s delivery address as a test case. A compact preview can show the current destination while keeping the order visible. Expand the sheet to edit the address. For this example, try three resting heights of approximately 15%, 50% and 92%. Treat these as starting points and check the available height with the keyboard open. A quick downward flick can dismiss a sheet, while a short, slow drag returns it to a resting height. Provide a visible close control and protect unsaved edits across dismissal methods.

### Dividers in settings and tables

Group related rows with spacing and subtle surface changes. Where a separator helps scanning, use one level of divider and inset it to the text edge. Try 6–8% opacity for decorative rules and check the result on each surface. Align table columns with headers, whitespace and consistent numbers. Reserve stronger outlines for focus, selection and input boundaries. If the outline identifies an input, check its 3:1 contrast against the adjacent surface.

## Screen states and language

| Situation | What the interface should show |
|---|---|
| Loading | Reserve space for incoming content. Give an action in progress a short label such as “Saving changes…” |
| First use | Explain what belongs here and offer a first action, such as “Create a project.” |
| No matches | Keep the query visible and offer “Clear filters.” |
| Error | Identify the failed action, explain what was preserved and provide a recovery step. |
| Partial or offline | Keep available information visible, label stale data and identify which action can be retried. |
| Success | Confirm the outcome near the action. Offer Undo when the change can be reversed. |

Use the same noun for an object in navigation, forms and confirmations. Use visible labels for unfamiliar icons. Pair status colors with text so the message survives in grayscale.

Use a skeleton when incoming content has a predictable layout and a spinner for an action with an uncertain result shape. For a blank editor, make the title editable and show where typing begins. During onboarding, help the user complete a real task they can return to.

After sending an invoice, identify the recipient and offer “View invoice” or “Send another.” Use specific action labels such as “Create workspace.”

**Notification badges.** Define what the count means, when it clears and how zero and large counts appear.

**Notifications.** Distinguish transient confirmations from events people may need to revisit. Make the latter available in a notification history. For a brief confirmation toast, try the lower right on desktop and the top safe area on mobile. Check that it leaves the active field and next action visible.

**Copy feedback.** Confirm a successful copy beside the control. If copying fails, leave the value selectable.

## Icons and motion

Choose one icon family per project. Start with a consistent 2px stroke on a 24px artboard, 16px icons in text and 20–24px in controls. Let icons inherit text color. Give icon-only controls accessible names.

| Interaction | Starter timing | Reduced-motion behavior |
|---|---|---|
| Hover or selected state | 100–150ms color transition | Show final color immediately |
| Menu or popover | 180ms ease-out entrance, 120ms ease-in exit | Show or hide immediately |
| Sheet or dialog | 240ms entrance, 160ms exit | Remove translation and preserve focus behavior |

Motion should explain a state change. Keep the outcome understandable with animation turned off.

**Card-to-page transitions.** Give each list item a unique view-transition name based on its stable ID. After sorting the list, open a card and check that its own preview animates into the detail page.

**Figure 8. One listing image moving from card to detail**

This worked desktop example uses a 4:3 listing photo and an illustrative 240 ms duration. Coordinates are CSS pixels measured from the same viewport origin. The start and end rectangles come from the rendered layouts in an implementation.

| Stage | Time | Image position (x, y) | Image size | Interaction |
|---|---:|---|---|---|
| Select listing 42 | 0 ms | (96, 240) | 256 × 192 px | Capture the selected photo with the name `listing-photo-42`. |
| Transition in progress | 120 ms | (80, 168) | 448 × 336 px | Illustrative midpoint for linear interpolation. The photo retains its 4:3 shape. |
| Detail view | 240 ms | (64, 96) | 640 × 480 px | The destination photo has the same name. Its final position belongs to the detail layout. |

Apply the shared name to one image per rendered state. Derive it from the listing ID so sorting cannot pair the detail image with a different card. With reduced motion enabled, show the destination immediately (0 ms of movement). Test Back after opening a sorted result and restore focus to the originating card when it is still present.


**Drag and drop.** Show the destination before the drop and offer a keyboard-accessible move action. Keep focus on the moved item.

On a dense work list, distinguish selection from hover and expose row actions on touch and keyboard. Use consistent row alignment. A parent selector such as `:has()` can highlight a field group when its input is invalid.

## UX workflow reference

The supplied UX Engine slides describe four commands and two roles, a designer and a reviewer. The following workflow can also be followed manually.

| Command in the reference | When to use it | Expected output |
|---|---|---|
| `/ux-design` | Before implementing a screen | Identify the user and task, sketch the wireframe, specify the primary action and record reusable decisions in DESIGN.md. Describe loading, empty, error, success, partial-data and offline behavior where relevant. |
| `/ux-audit` | When an existing flow is hard to use | Identify the exact control or state causing friction, describe its effect on the task, rank findings by impact and give a concrete fix. |
| `/ux-review` | Before merging a UI change | Review changed files for lost states and departures from shared components. Give each finding a blocking or nonblocking verdict and a proposed correction. |
| `/restyle` | When behavior works but the visual treatment needs refinement | Compare the same screen before and after. Adjust type hierarchy, semantic colors, spacing, borders, radii and shadows while preserving behavior and structure. |

The eight skills named in the slides are `ux-intent-discovery`, `information-hierarchy`, `state-completeness`, `form-ux`, `feedback-and-affordance`, `ux-auditor`, `design-system` and `visual-character`.

## Review and maintain

- [ ] Test the representative screen at 360px, on both sides of 768px, and at 1600px. At 1600px the capped container has 200px margins.
- [ ] Place the card list in a narrow panel on a wide screen. Check that it wraps without page overflow.
- [ ] Complete the main task by keyboard. Check focus visibility, reading order, modal dismissal and return focus.
- [ ] Try a critical submit action twice in quick succession and confirm only one operation completes.
- [ ] Check missing values, large counts, mixed-length rows, long titles, larger text, contrast, touch targets and reduced motion using realistic content.
- [ ] Exercise empty, filtered, pending, failed and successful outcomes. Verify that a failed submission retains user input.
- [ ] Record any exception below with its reason and scope. Promote it to a shared rule when another screen needs the same behavior.

| Date | Decision or exception | Scope and reason | Owner |
|---|---|---|---|
| [Date] | [What changed?] | [Which screens and why?] | [Name] |

**Implementation prompt.** “Use this project's DESIGN.md when building [screen]. Reuse its tokens and components. Implement the main task, relevant recovery states, responsive layout and keyboard behavior. Report any decision the blueprint leaves open.”

Adapted from the supplied Design Motion design system guide and UI Geometry sheets. Palette, component examples and project fields are editable starter choices.
