# Capability: Launch Conversion and Trust

## Purpose

Make the public experience understandable, shareable, and safe to charge for on day
one while preserving a truthful scope. The site has exactly one primary conversion
path — the Buyer Decision Report — and every page carries the legal, methodological,
and support surfaces a buyer needs before paying. Public metadata (Open Graph,
sitemap, robots) makes the product discoverable; report routes are explicitly
excluded from indexing.

## Requirements

### Requirement: One primary conversion path

The public home and car pages SHALL expose one coherent CTA to the Buyer Decision
Report. The offer explains price, value, and data limitations clearly — no
fabricated social proof, testimonials, or unverifiable metrics.

#### Scenario: CTA on car detail page
- **WHEN** a visitor views `/car.php?id=lexus-rx350-2012-manual`
- **THEN** a single "Get the Buyer Decision Report" call-to-action is visible
  prominently on the page

#### Scenario: CTA on home page
- **WHEN** a visitor views `/`
- **THEN** the hero section explains the product and links to browse — no
  aggressive pop-ups or multiple competing CTAs

#### Scenario: Offer explains contents
- **WHEN** the report offer is displayed
- **THEN** it lists what is included: deterministic cost projection, repair profile,
  price/TCO context, sources, timestamps, and data-state disclosure

#### Scenario: Offer explains limitations
- **WHEN** the report offer is displayed
- **THEN** it states what the report is NOT: not a VIN-specific inspection, not
  financial or legal advice, not a guarantee of future repair costs

#### Scenario: No fabricated social proof
- **WHEN** any public page is rendered
- **THEN** no testimonials, star ratings, "X buyers purchased", or similar social
  proof is displayed unless independently verifiable

#### Scenario: Honest metrics only
- **WHEN** the site displays aggregate numbers (car count, average price)
- **THEN** the number reflects actual database state and is labeled with its data
  state (`demo_seeded`, `source_verified`, etc.)

#### Scenario: Payment disabled state
- **WHEN** payments are disabled via feature flag
- **THEN** the CTA becomes a waitlist or "coming soon" prompt
- **AND** a support/contact path is provided instead of checkout
- **AND** no price is displayed (no charge promise when checkout is unavailable)

### Requirement: Legal and support information

The system SHALL link to privacy, terms, refund policy, methodology, and a support
contact from every public page before payments are enabled. These pages SHALL be
accessible without authentication.

#### Scenario: Footer links on every page
- **WHEN** any public page is rendered
- **THEN** the footer contains links to: Privacy Policy, Terms of Service, Refund
  Policy, Methodology, and Contact

#### Scenario: Privacy policy content
- **WHEN** a visitor opens the privacy page
- **THEN** it describes: what personal data is collected (email for report delivery),
  how it is used (receipt, report link), retention period, deletion process, and
  third-party processors (payment provider, email sender)

#### Scenario: Terms of service content
- **WHEN** a visitor opens the terms page
- **THEN** it describes: the product is informational, not a vehicle inspection or
  financial advice; limitation of liability; governing law; dispute resolution

#### Scenario: Refund policy content
- **WHEN** a visitor opens the refund policy
- **THEN** states the refund window (e.g. 14 days), conditions (report not yet
  delivered, or delivered but materially inaccurate), and the process to request
  a refund

#### Scenario: Methodology content
- **WHEN** a visitor opens the methodology page
- **THEN** it explains: how repair costs are researched, how longevity scores are
  derived, how projections are computed deterministically, and the limitations of
  model-derived data

#### Scenario: Support contact
- **WHEN** a visitor clicks the contact link
- **THEN** a support email address or contact form is accessible without login

#### Scenario: Legal pages without auth
- **WHEN** any legal page is requested
- **THEN** it returns HTTP 200 with the full content — no redirect to login

### Requirement: Public launch hygiene

The public site SHALL have a canonical production URL, title/description/Open Graph
metadata, robots/sitemap policy, and report routes SHALL be marked noindex.

#### Scenario: Canonical URL
- **WHEN** any public page is rendered
- **THEN** the `<head>` includes a `<link rel="canonical" href="<production-url>">`
  tag pointing to the canonical production URL

#### Scenario: Title and description metadata
- **WHEN** any public page is rendered
- **THEN** the `<head>` includes a unique `<title>` and `<meta name="description">`
  for that page (not a generic duplicate)

#### Scenario: Open Graph metadata
- **WHEN** a car page is shared on social media or messaging
- **THEN** the `<head>` includes `og:title`, `og:description`, `og:image`,
  `og:url`, and `og:type` metadata for a meaningful share card

#### Scenario: Report routes are noindex
- **WHEN** any report URL is rendered
- **THEN** the response includes `<meta name="robots" content="noindex">` and the
  `X-Robots-Tag: noindex` HTTP header

#### Scenario: Robots.txt
- **WHEN** a client requests `/robots.txt`
- **THEN** the response allows crawling of public pages and disallows report routes
  (`Disallow: /report/`)

#### Scenario: Sitemap
- **WHEN** a client requests `/sitemap.xml`
- **THEN** the response lists all public pages (home, analytics, car detail pages,
  legal pages) with last-modified timestamps — report URLs are excluded

#### Scenario: Production URL in metadata
- **WHEN** `APP_URL` is set to a production host
- **THEN** all canonical URLs, Open Graph URLs, and sitemap URLs use the production
  host — no `localhost` leaks

### Requirement: Operable launch

The system SHALL document and support deploy, smoke checks, support handling,
payment disablement, data-freshness downgrade, backup restore, and rollback
procedures.

#### Scenario: Deploy runbook exists
- **WHEN** the launch runbook is reviewed
- **THEN** it contains: deployment steps, environment variable checklist, post-deploy
  smoke test steps, and rollback procedure

#### Scenario: Smoke test after deploy
- **WHEN** a deploy completes
- **THEN** the operator verifies: `/health` returns 200, `/` renders cars,
  `/car.php?id=<seed-id>` renders a car detail, `/api/cars` returns JSON, the report
  CTA is visible

#### Scenario: Payment provider outage
- **WHEN** the checkout provider is unreachable or its API returns errors
- **THEN** the site remains browsable with no charge promise
- **AND** the report CTA becomes a waitlist/contact prompt
- **AND** an `operations_event` of type `checkout_unavailable` is logged

#### Scenario: Data-freshness downgrade
- **WHEN** a source scrape fails and data transitions to stale or unavailable
- **THEN** the UI automatically downgrades the displayed data state
- **AND** a warning banner is shown — the failure is visible, not hidden
- **AND** the free browsing experience remains functional

#### Scenario: Rollback
- **WHEN** a deployment must be rolled back
- **THEN** the operator runs the documented rollback command (e.g. `flyctl rollback`)
- **AND** the previous version is restored without database changes
- **AND** the database from before the bad deploy remains compatible (no forward-only
  schema migrations in a release that might need rollback)

#### Scenario: Rollback preserves data
- **WHEN** a rollback is executed
- **THEN** the database is unchanged — rollback only affects application code
- **AND** `/health` returns ok with the same car count and data state

### Requirement: Honest data disclosures on public pages

Every public page that displays data SHALL include honest context about the data's
provenance and limitations.

#### Scenario: Demo data banner
- **WHEN** the feed data state is `demo_seeded`
- **THEN** the home page displays a banner: "Showing curated demo data — live Prague
  listings coming soon"

#### Scenario: Stale data banner
- **WHEN** the feed data state is `stale`
- **THEN** the home page displays a banner: "Data may be stale — last verified
  <timestamp>"

#### Scenario: Unavailable source banner
- **WHEN** the feed data state is `unavailable`
- **THEN** the home page displays a banner: "Listing source temporarily unavailable
  — showing last known data"

#### Scenario: Report data state in snapshot
- **WHEN** a report is rendered
- **THEN** the data state at the time of purchase is prominently displayed
  alongside the generation timestamp and data sources

#### Scenario: Methodology link near data
- **WHEN** analytics or market data is displayed
- **THEN** a "How this works" or "Methodology" link is visible nearby
