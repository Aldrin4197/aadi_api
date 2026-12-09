---
name: workspace-ux-engine
description: Design, audit, restyle, and review user interfaces in this workspace. Use for interface design, UI audits, visual redesigns, implementation reviews against a brief or design system, dashboards, responsive layouts, overlays (modals, drawers, bottom sheets), forms, control selection, and motion or view transitions.
---

# Workspace UX Engine

Work from the repository's own design context, not generic taste. Everything this skill needs is in this folder:

- [Visual system](references/visual-system.md): concentric corners, spacing, type, cards, tokens, dashboards.
- [Interactions](references/interactions.md): control choice, overlay surfaces, motion, form and accessibility checks.

## Before changing any UI

1. Read the repository instructions, any `DESIGN.md` or equivalent, theme tokens, shared components, and neighboring screens.
2. Identify the user, their primary task, the most consequential failure, and the recovery path.
3. Reuse established patterns. When the brief is incomplete and the decision is reversible, state a reasonable assumption and continue.

## Modes

Pick the mode from the user's request. If the request spans modes, do them in this order: audit, design, restyle, review.

- **Design**: define the primary task, action hierarchy, content order, and relevant states. Produce a brief or implement the screen, as requested.
- **Audit**: report findings in severity order. For each, give the location, observed behavior, user impact, proposed fix, and how to verify it. Edit code only when asked.
- **Restyle**: diagnose typography, color, spacing, hierarchy, and surface treatment. Preserve product behavior, routes, and data flow. Use comparable before and after captures when possible.
- **Review**: compare the implementation with the brief and design system. Walk through the main task, one realistic failure and its recovery, and narrow and wide layouts. Label each point as a rendered observation or a source-inspection finding.

## Companion ux-engine skills

The repository also has the ux-engine rule skills in [`.agents/skills`](../../../.agents/skills). When they are present, use them for the hard rules instead of restating them, and use this skill for the topics they lack (corners, overlay surfaces, motion, dashboards, restyle):

| Mode | Delegate to | Notes |
|---|---|---|
| Audit | [ux-auditor](../../../.agents/skills/ux-auditor/SKILL.md) | Use its severity rubric and output format. Add a "how to verify" line to each finding. |
| Design | [intent-discovery](../../../.agents/skills/intent-discovery/SKILL.md), then [state-completeness](../../../.agents/skills/state-completeness/SKILL.md), [information-hierarchy](../../../.agents/skills/information-hierarchy/SKILL.md) | Follow its brief gate. Skip the questions only if the user says to, and mark assumptions `[ASSUMED]`. |
| Restyle | [visual-character](../../../.agents/skills/visual-character/SKILL.md), [design-system](../../../.agents/skills/design-system/SKILL.md) | Then apply the visual-system reference. |
| Forms and feedback | [form-ux](../../../.agents/skills/form-ux/SKILL.md), [feedback-affordance](../../../.agents/skills/feedback-affordance/SKILL.md) | Then apply the interactions reference. |

Precedence when guidance conflicts: the repository's `DESIGN.md`, then the ux-engine rules, then this skill. If the companion skills are absent, this skill and its references stand alone.

## Content and state rules

- Put the main action and the information needed for it first.
- Cover loading, empty, error, success, partial, and offline states when they apply.
- Distinguish first-use empty from filtered no-results, and offer a different next action for each.
- Preserve user input during recoverable failures and give a clear next action.

## Finish

Run the narrowest available check (build, tests, or a rendered look at narrow and wide widths) and report what was and was not verified.
