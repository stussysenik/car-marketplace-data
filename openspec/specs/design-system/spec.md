# Capability: design-system

## Purpose

A Scandinavian design token system that makes the data the design. Light and dark
themes via CSS custom properties on `data-theme`. Typography-driven, minimal chrome,
generous whitespace, monospace numbers, 1px borders, no decorative effects. Color is
reserved for semantic meaning only — longevity score, price vs. market, repair
urgency, data state.

## Design Principles

1. **Typography first.** System font stack. No decorative typefaces. Weight and
   scale do the work color can't.
2. **Muted palette.** Off-white and warm charcoal. One accent (muted amber).
   Semantic colors only for data meaning.
3. **Generous whitespace.** Line-height 1.6+. Padding in increments of 8px. No cramming.
4. **Restrained color use.** 1px solid borders. No shadows, no gradients, no glow effects.
5. **Functional beauty.** No decorative elements. Every pixel earns its place.

## Token System

```css
:root {
  /* Typography */
  --font-sans: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
  --font-mono: 'SF Mono', 'Fira Code', 'Fira Mono', monospace;
  --font-size-xs: 0.75rem;   --font-size-sm: 0.875rem;
  --font-size-base: 1rem;    --font-size-lg: 1.125rem;
  --font-size-xl: 1.25rem;   --font-size-2xl: 1.5rem;  --font-size-3xl: 2rem;
  --line-height: 1.6;

  /* Spacing */
  --space-1: 4px;   --space-2: 8px;   --space-3: 12px;
  --space-4: 16px;  --space-5: 24px;  --space-6: 32px;  --space-8: 48px;

  /* Radius — barely rounded */
  --radius: 2px;
}

:root, [data-theme="light"] {
  --bg: #FAFAF9;       --surface: #FFFFFF;     --surface-2: #F5F5F4;
  --border: #E7E5E4;   --border-strong: #D6D3D1;
  --text: #1C1917;     --text-dim: #78716C;    --text-faint: #A8A29E;
  --accent: #D97706;   --accent-hover: #B45309; --accent-surface: #FFFBEB;
  --danger: #DC2626;   --success: #16A34A;     --warning: #CA8A04;
}

[data-theme="dark"] {
  --bg: #1C1917;       --surface: #292524;     --surface-2: #44403C;
  --border: #44403C;   --border-strong: #57534E;
  --text: #FAFAF9;     --text-dim: #A8A29E;    --text-faint: #78716C;
  --accent: #F59E0B;   --accent-hover: #D97706; --accent-surface: #451A03;
  --danger: #EF4444;   --success: #22C55E;     --warning: #EAB308;
}
```

## Requirements

### Requirement: Theme toggle
The system SHALL provide a theme toggle in the header that switches between light and
dark modes. The toggle sets `data-theme` on `<html>` and persists the choice to
`localStorage`. On load, the system checks `localStorage` first, then
`prefers-color-scheme`.

#### Scenario: Toggle to dark
- **WHEN** a user clicks the theme toggle while in light mode
- **THEN** `data-theme="dark"` is set on `<html>`
- **AND** the choice is saved to `localStorage`
- **AND** all CSS variables switch to dark values

#### Scenario: Toggle to light
- **WHEN** a user clicks the theme toggle while in dark mode
- **THEN** `data-theme="light"` is set on `<html>`
- **AND** the choice is saved to `localStorage`

#### Scenario: Toggle persists across reload
- **WHEN** a user has selected dark mode and reloads the page
- **THEN** dark mode is applied before the first paint (no flash)

#### Scenario: System preference as default
- **WHEN** a user visits for the first time with no `localStorage` preference
- **THEN** the theme matches `prefers-color-scheme` (dark if the OS is in dark mode)

### Requirement: No FOUC
The system SHALL apply the theme before the first paint. A small inline script in
`<head>` reads `localStorage` and sets `data-theme` before any CSS loads.

#### Scenario: Inline script in head
- **WHEN** the HTML document loads
- **THEN** an inline `<script>` in `<head>` runs before the body renders
- **AND** it reads `localStorage.getItem('theme')` and calls
  `document.documentElement.setAttribute('data-theme', t)`
- **AND** no flash of unstyled content or wrong-theme content occurs

### Requirement: Semantic color usage
The system SHALL reserve color for data meaning only — longevity score (success/
warning/danger), price indicators (warning for above-market, success for below),
repair urgency (danger for overdue, warning for soon), data state (success/warning/
danger for fresh/stale/expired). No decorative color.

#### Scenario: Longevity score colors
- **WHEN** a longevity score >= 85 is rendered
- **THEN** it uses `var(--success)` color
- **AND** scores >= 70 use `var(--warning)`
- **AND** scores < 70 use `var(--danger)`

#### Scenario: Price vs market colors
- **WHEN** a car's price is >5% above market
- **THEN** the market badge uses `var(--warning)` color
- **AND** prices >5% below market use `var(--success)`
- **AND** prices within ±5% use neutral color

#### Scenario: Repair urgency colors
- **WHEN** a repair is overdue (trigger_km <= current mileage)
- **THEN** the urgency tag uses `var(--danger)` background
- **AND** when within 5,000 km, `var(--warning)`
- **AND** when within 15,000 km, subtle `var(--warning)` tint

### Requirement: Monospace for numbers
The system SHALL render all numeric values (prices, mileage, scores, distances,
years, counts) in `font-mono` for alignment and scannability.

#### Scenario: Price in monospace
- **WHEN** a price value is rendered
- **THEN** it uses `font-family: var(--font-mono)`

#### Scenario: Mileage in monospace
- **WHEN** a mileage value is rendered
- **THEN** it uses `font-family: var(--font-mono)`

#### Scenario: Score ring number in monospace
- **WHEN** the score ring label is rendered
- **THEN** the numeric score uses `font-family: var(--font-mono)`

### Requirement: Scandinavian table styling
The system SHALL render tables with no outer border, 1px horizontal row dividers
only, and generous cell padding. Header row uses a slightly darker surface
background.

#### Scenario: Borderless table
- **WHEN** a table is rendered (repair items, analytics, etc.)
- **THEN** there is no outer border
- **AND** rows are separated by `1px solid var(--border)` horizontal lines only

#### Scenario: Header styling
- **WHEN** a table header row is rendered
- **THEN** it uses `var(--surface-2)` background
- **AND** header text is `var(--text-dim)` and smaller font size

### Requirement: Score ring visualization
The system SHALL render a circular SVG progress ring for longevity scores. The ring
fills proportionally to the score (0–100) and uses semantic colors.

#### Scenario: Ring fill proportion
- **WHEN** a score of 94 is rendered
- **THEN** the ring's stroke-dashoffset leaves 6% unfilled (94% of circumference)

#### Scenario: Ring color by score
- **WHEN** the ring is rendered
- **THEN** the stroke color is `var(--success)` for >= 85, `var(--warning)` for >= 70,
  `var(--danger)` for < 70

#### Scenario: Ring sizes
- **WHEN** a score ring is rendered
- **THEN** it supports at least three sizes: small (feed rows), medium (cards),
  large (detail page hero)
