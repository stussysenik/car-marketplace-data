# Change: Frontend State Consolidation

## Problem

Client behavior is split between inline Alpine objects, inline scripts, and two
CSS entry points. That makes a rendered element harder to trace to its source
and allows state transitions to drift between pages.

## Decision

Keep PHP as the server-rendered view layer behind the existing `index.php` front
controller. Move browser behavior into one explicit state machine in
`assets/app.js`, and use `assets/app.css` as the only application stylesheet.

## Non-goals

- Rewriting server-rendered PHP templates into a client-side application.
- Introducing a build step or a new frontend framework.
- Changing route URLs or API contracts.

