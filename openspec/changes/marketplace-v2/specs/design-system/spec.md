# Capability: Scandinavian Design System

## Purpose

Replace the dark-only Tachyons-override CSS with a proper Scandinavian design
token system. Light and dark themes via CSS custom properties on `data-theme`.
Typography-driven, minimal chrome, generous whitespace. The data is the design.

## Design Principles

1. **Typography first.** System font stack. No decorative typefaces. Weight and
   scale do the work color can't.
2. **Muted palette.** Off-white and warm charcoal. One accent (muted amber `#D97706`).
   Semantic colors only for data (longevity score, price indicators).
3. **Generous whitespace.** Line-height 1.6+. Padding in increments of 8px. No cramming.
4. **Restrained color use.** 1px solid borders. No shadows, no gradients, no glow effects.
5. **Functional beauty.** No decorative elements. Every pixel earns its place.

## Token System

```css
:root {
  /* Typography */
  --font-sans: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
  --font-mono: 'SF Mono', 'Fira Code', 'Fira Mono', monospace;
  --font-size-xs: 0.75rem;
  --font-size-sm: 0.875rem;
  --font-size-base: 1rem;
  --font-size-lg: 1.125rem;
  --font-size-xl: 1.25rem;
  --font-size-2xl: 1.5rem;
  --font-size-3xl: 2rem;
  --line-height: 1.6;

  /* Spacing */
  --space-1: 4px;
  --space-2: 8px;
  --space-3: 12px;
  --space-4: 16px;
  --space-5: 24px;
  --space-6: 32px;
  --space-8: 48px;

  /* Radius — barely rounded */
  --radius: 2px;
}

/* Light theme (default) */
:root, [data-theme="light"] {
  --bg: #FAFAF9;
  --surface: #FFFFFF;
  --surface-2: #F5F5F4;
  --border: #E7E5E4;
  --border-strong: #D6D3D1;
  --text: #1C1917;
  --text-dim: #78716C;
  --text-faint: #A8A29E;
  --accent: #D97706;
  --accent-hover: #B45309;
  --accent-surface: #FFFBEB;
  --danger: #DC2626;
  --success: #16A34A;
  --warning: #CA8A04;
}

/* Dark theme */
[data-theme="dark"] {
  --bg: #1C1917;
  --surface: #292524;
  --surface-2: #44403C;
  --border: #44403C;
  --border-strong: #57534E;
  --text: #FAFAF9;
  --text-dim: #A8A29E;
  --text-faint: #78716C;
  --accent: #F59E0B;
  --accent-hover: #D97706;
  --accent-surface: #451A03;
  --danger: #EF4444;
  --success: #22C55E;
  --warning: #EAB308;
}
```

## Requirements

### Requirement: Theme toggle
The system SHALL provide a theme toggle in the header that switches between light
and dark modes. The toggle sets `data-theme` on `<html>` and persists the choice
to `localStorage`. On load, the system checks `localStorage` first, then
`prefers-color-scheme`.

#### Scenario: Toggle to dark
- **WHEN** a user clicks the theme toggle while in light mode
- **THEN** `data-theme="dark"` is set on `<html>`
- **AND** the choice is saved to `localStorage`
- **AND** all CSS variables switch to dark values

#### Scenario: Toggle persists across reload
- **WHEN** a user has selected dark mode and reloads the page
- **THEN** dark mode is applied before the first paint (no flash)

### Requirement: No FOUC
The system SHALL apply the theme before the first paint. A small inline script
in `<head>` reads `localStorage` and sets `data-theme` before any CSS loads.

### Requirement: Semantic color usage
The system SHALL reserve color for data meaning only — longevity score (green/
amber/red), price indicators (accent for above-market, neutral for at/below),
repair urgency (warning accent for soon-due items). No decorative color.

### Requirement: Scandinavian table styling
The system SHALL render tables with no outer border, 1px horizontal row dividers
only, and generous cell padding. Header row uses a slightly darker surface background.

### Requirement: Monospace for numbers
The system SHALL render all numeric values (prices, mileage, scores) in
`font-mono` for alignment and scannability.
