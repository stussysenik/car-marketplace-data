# Capability: Feed State & Listing Experience

## Purpose

The feed is the product's first impression and primary workspace. It presents
every car in the dataset as a scannable list with live filtering, market context
(price vs. average), and a toggle between two view modes: a text-dense list and
an image-forward gallery. The feed honors the "Timeless" philosophy — sort by
longevity by default — while giving the user full control.

## Data Model: Feed Item

```
Car {
  id, make, model, trim, year, mileage_km, price_czk,
  fuel, transmission, body_type, image_url,
  longevity_score, avg_annual_repair_czk,
  common_failures[]: { part, trigger_km, cost_czk, category, source_url },
  market: {
    avg_price_czk,          // avg for same make/model/year band
    price_vs_market_pct,    // +12% or -8%
    total_listings          // how many like this in Prague right now
  },
  scraped_at,               // ISO 8601 — when this listing was last refreshed
  source_url                // original listing URL
}
```

## Feed View Modes

### List view (default)
```
┌─────────────────────────────────────────────────────────────┐
│ 2012 Lexus RX350 350 AWD                                    │
│ 148 000 km · manual · petrol · 315 000 Kč                  │
│ longevity 94 · market avg 302 000 Kč (+4%) · 12 listings   │
│ ⚠ water pump @ 150k · suspension bushings @ 160k           │
│ updated 2h ago · sbazar.cz                                  │
└─────────────────────────────────────────────────────────────┘
```

### Gallery view
```
┌──────────────────┐  ┌──────────────────┐
│  [IMAGE]         │  │  [IMAGE]         │
│  2012 Lexus      │  │  2005 Infiniti   │
│  RX350 350 AWD   │  │  FX35 35 AWD     │
│  315 000 Kč      │  │  195 000 Kč      │
│  longevity: 94   │  │  longevity: 88   │
│  ⚠ 2 repairs due │  │  ⚠ 1 repair due  │
└──────────────────┘  └──────────────────┘
```

## Requirements

### Requirement: Feed page at `/`
The system SHALL render a feed page at `/` that shows all cars in a list view by
default. Each row shows: year, make/model/trim, mileage, fuel, transmission, price,
longevity score, market average comparison, next repair urgency, and listing age.

#### Scenario: Default sort
- **WHEN** a user visits `/`
- **THEN** cars are sorted by `longevity_score` descending (most reliable first)

#### Scenario: Feed displays market context
- **WHEN** the feed renders, each car shows its `price_vs_market_pct`
- **AND** cars above market are tinted with accent color
- **AND** cars at or below market use neutral/dim color

### Requirement: Live filtering
The system SHALL filter the feed live as the user adjusts controls. Filters:
min longevity (range), max price (number), make (dropdown), transmission
(dropdown), fuel (dropdown), body type (dropdown), sort (longevity/price/newest/
nearest-cost). The htmx request returns rendered HTML partials.

### Requirement: View toggle
The system SHALL provide a list/gallery toggle in the feed header. The toggle is
client-side state (Alpine). No page reload.

### Requirement: Sort options
The system SHALL offer these sort modes:
- Longevity (default, desc) — most reliable first
- Price (asc/desc)
- Newest — most recently scraped first
- Best value — lowest `price + total_remaining_repair_czk` first

### Requirement: Scrape freshness indicator
The system SHALL show the time since the last scrape in the feed footer:
"Updated 3h ago · 847 cars · 312 updated today"

### Requirement: Repair urgency
The system SHALL show the next due repair for each car as a compact tag with a
⚠ indicator, including the part name and trigger mileage.

#### Scenario: Urgency visibility
- **WHEN** a car's next repair trigger is within 10,000 km of its current mileage
- **THEN** the tag uses warning color
- **AND** when the repair is overdue, danger color

### Requirement: Image handling
The system SHALL display the car's `image_url` in gallery view. In list view,
no image — text only. If `image_url` is null, a muted placeholder with the
car's initials is shown.
