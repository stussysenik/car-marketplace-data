# Capability: Car Detail — Individual Repairs & Parts Sourcing

## Purpose

The car detail page is where the buyer decides. Beyond the existing cost
projection and similarity features, it now provides a detailed breakdown of every
common failure: the part name, its OEM category, estimated repair difficulty,
typical labor hours, sourcing links, and the cost trend (is this part getting
more or less expensive over time?). This turns the detail page from a static
report into a living sourcing guide.

## Data Model: Repair Item

```
RepairItem {
  part: string,                    // "Water pump"
  category: string,                // "engine" | "brakes" | "suspension" | "electrical" | "drivetrain" | "exhaust" | "body"
  trigger_km: number,              // 150000
  cost_czk: number,                // 9000
  labor_hours: number,             // 3.5
  difficulty: "DIY" | "shop",     // self-classified
  source_urls: string[],           // links to autodoc, alza, partsouq, etc.
  cost_trend: "rising" | "stable" | "falling",  // computed from scrape history
  alternatives: {                  // cheaper alternatives to the OEM part
    aftermarket: number,           // cost_czk
    used: number                   // cost_czk (if available)
  }
}
```

## Requirements

### Requirement: Enhanced car detail page
The system SHALL render a detail page at `/car.php?id=<id>` that includes:
- Header with all car facts
- At-a-glance stats (longevity, avg repairs/yr, cost to 200k, km to 200k)
- Price vs. market comparison
- Repair profile (existing)
- Cost projection (existing)
- Individual repair items with sourcing information (new)
- Similar cars (existing)

### Requirement: Repair item detail
The system SHALL display each common failure as an expandable section showing:
- Part name and category badge
- Trigger mileage and estimated labor hours
- Difficulty classification (DIY badge or Shop badge)
- Cost with trend indicator (rising/falling/stable)
- Source links with the cheapest option highlighted

#### Scenario: Expandable repair item
- **WHEN** a user clicks a repair item in the failure table
- **THEN** the row expands to show labor hours, difficulty, source links, and cost trend

#### Scenario: Sourcing links
- **WHEN** a repair item has `source_urls`
- **THEN** each source is rendered as an external link with the supplier name and price

#### Scenario: Cost trend
- **WHEN** historical cost data exists for a part
- **THEN** the trend (rising/falling/stable) is shown with a small arrow indicator

### Requirement: Parts sourcing view
The system SHALL provide a "parts" tab on the car detail page that groups all
common failures by category (engine, brakes, suspension, etc.) and shows the
total cost to address all issues at once — useful for buyers negotiating price.

### Requirement: API exposure
The system SHALL expose all repair item data via the JSON API at
`/api/car.php?id=<id>`, including sourcing links and cost trends.
