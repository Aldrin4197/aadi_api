# Interactions

## Choosing controls

- **Checkbox**: independent choices and multi-select. A parent checkbox exposes checked, unchecked, and mixed states.
- **Switch**: an on/off preference that applies immediately.
- **Radio group**: a short list of mutually exclusive choices.
- **Select**: a longer list, or when space is limited.
- **Segmented control**: two to four short choices that users switch often. Use tab semantics when the control switches between panels.

## Choosing a surface

Choose by what the user needs to keep in view.

- **Mobile bottom sheet or bounded desktop drawer**: a short task that benefits from page context.
- **Modal**: the flow needs an intentional pause, such as confirming an irreversible action.
- **Page**: a substantial, multi-step, or independently navigable task.

For sheets:

- Pick snap points by purpose, such as peek, half, and full.
- If swipe dismissal exists, consider direction and velocity as well as distance.
- Provide an explicit close action.
- Preserve unsaved work.
- Keep the form usable with the on-screen keyboard open.
- Verify focus handling and restore focus to the opener where appropriate.

## Motion

Use motion to show continuity, not decoration.

- For a card-to-detail morph on the web, give matching elements the same `view-transition-name` across snapshots. For repeated items, derive unique names from stable IDs.
- Prefer the existing framework's transition support or the native View Transition API where appropriate.
- With `document.startViewTransition()`, make sure the callback captures the actual committed UI update.
- Normal navigation and state updates must still work without animation.
- Respect `prefers-reduced-motion`.
- Use a trigger-origin transition for an overlay only when it makes the connection clearer.

## Verification checklist

- Labels persist (not placeholder-only).
- Validation timing is useful, not premature.
- Duplicate submissions are prevented.
- The form recovers after a server or network failure, with input preserved.
- Keyboard access works, and focus indicators are visible.
- Contrast and touch targets are sufficient.
- Focus returns to the trigger after an overlay closes.
- Status messages are meaningful and announced.
- The layout holds at zoom and with long content.
