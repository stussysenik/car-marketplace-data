# Capability: Paid Buyer Decision Report

## Purpose

Convert Timeless's deterministic ownership analysis into one clear, purchasable
product without becoming a vehicle marketplace or handling card data. The product
sells information — a frozen, timestamped snapshot of the repair-cost thesis for one
specific car — not the vehicle itself.

A buyer browses the free listing, sees the report offer, pays through hosted
checkout, and receives a durable, shareable report link by email. The report is
immutable: even if the underlying listing changes later, the purchaser sees exactly
what was purchased.

## Data Model

```
ReportRequest {
  id: string (opaque token),        // internal reference
  car_id: string NOT NULL,          // the car this report covers
  email: string NOT NULL,           // purchaser email for receipt + report link
  amount_czk: integer NOT NULL,     // server-configured price, never browser-trusted
  currency: string NOT NULL DEFAULT 'CZK',
  status: 'pending'|'paid'|'failed'|'refunded',
  data_state: string NOT NULL,      // snapshot of car's data state at purchase time
  projection_version: string,       // version identifier for the projection algorithm
  created_at: ISO 8601,
  paid_at: ISO 8601
}

Payment {
  id: string,
  request_id: string NOT NULL REFERENCES report_requests(id),
  provider_session_id: string,      // checkout session ID from payment provider
  provider_event_id: string UNIQUE, // idempotency key — deduplicates webhook replays
  status: 'pending'|'confirmed'|'failed'|'refunded',
  paid_at: ISO 8601
}

Report {
  id: string,
  request_id: string NOT NULL REFERENCES report_requests(id),
  snapshot_json: string NOT NULL,   // frozen car data + projection at generation time
  access_token_hash: string,        // hash of the opaque URL token
  generated_at: ISO 8601,
  expires_at: ISO 8601              // optional expiry for link-based access
}

OperationsEvent {
  id: string,
  type: string NOT NULL,            // 'payment_error', 'scrape_failure', 'webhook_invalid', etc.
  severity: 'info'|'warning'|'error'|'critical',
  payload_json: string,
  created_at: ISO 8601,
  resolved_at: ISO 8601
}
```

## Requirements

### Requirement: Report offer on car page

The system SHALL display a fixed-price Buyer Decision Report offer on every car
detail page when payments are enabled. The offer SHALL state the price, included
analysis, data state, and material limitations before checkout begins.

#### Scenario: Offer visible on car page
- **WHEN** a user views `/car.php?id=lexus-rx350-2012-manual` and payments are enabled
- **THEN** the page renders a "Get the Buyer Decision Report" call-to-action with the
  fixed price in CZK, a summary of what the report contains, and the current data
  state (`demo_seeded`, `source_verified`, `stale`, or `unavailable`)

#### Scenario: Demo data disclosure
- **WHEN** a car's `data_state` is `demo_seeded`
- **THEN** the offer explicitly labels the report as "based on curated/demo inputs"
  and SHALL NOT claim current listing verification or real-time market data

#### Scenario: Source-verified disclosure
- **WHEN** a car's `data_state` is `source_verified`
- **THEN** the offer states "source-verified" with the last verification timestamp

#### Scenario: Stale data disclosure
- **WHEN** a car's `data_state` is `stale`
- **THEN** the offer states "data may be stale" with the last successful scrape time

#### Scenario: Unavailable data state
- **WHEN** a car's `data_state` is `unavailable`
- **THEN** the offer states the source is currently unavailable and the report will
  use last-known data

#### Scenario: Payments disabled
- **WHEN** payments are disabled via feature flag
- **THEN** the offer is replaced with a "Report coming soon" or waitlist CTA — no
  price or checkout is presented

### Requirement: Server-owned checkout session

The system SHALL create hosted checkout sessions entirely on the server. The amount,
currency, and report inputs are server configuration — browser-supplied values SHALL
NOT determine the charge.

#### Scenario: Checkout session creation
- **WHEN** a buyer clicks "Get the report" and the server validates the car exists
- **THEN** the server creates a checkout session with the configured SKU, fixed amount
  in CZK, an opaque `report_request_id`, and return URLs (success + cancel)

#### Scenario: Browser cannot modify price
- **WHEN** a client submits a modified price parameter to the checkout endpoint
- **THEN** the server ignores it and uses the configured price, or rejects the request
  with 400 if the parameter is present and mismatched

#### Scenario: Missing or invalid car
- **WHEN** a buyer attempts checkout for a non-existent car ID
- **THEN** the server returns 404 without creating a checkout session

#### Scenario: Missing or invalid email
- **WHEN** a buyer submits checkout without a valid email
- **THEN** the server returns 400 with a validation error before creating a session

#### Scenario: Redirect to hosted checkout
- **WHEN** the checkout session is created successfully
- **THEN** the buyer is redirected to the provider's hosted payment page
- **AND** no card data ever touches the application server

### Requirement: Verified fulfilment via webhook

The system SHALL unlock a report ONLY after a signature-verified payment webhook has
recorded a confirmed payment. Success-redirect alone SHALL NOT create report access.

#### Scenario: Successful payment webhook
- **WHEN** the payment provider sends a valid, signature-verified "payment succeeded"
  event
- **THEN** the server records the payment as `confirmed`, marks the request `paid`,
  generates the report snapshot, and sends a receipt email with the report link

#### Scenario: Webhook signature verification
- **WHEN** a webhook arrives with an invalid or missing signature
- **THEN** the server returns 401, logs an `operations_event` of type
  `webhook_invalid`, and does NOT modify any payment or request state

#### Scenario: Replayed payment event (idempotency)
- **WHEN** the provider sends the same `provider_event_id` more than once
- **THEN** exactly one payment and one report entitlement exist — the duplicate is
  acknowledged but not acted upon

#### Scenario: Success redirect does NOT unlock report
- **WHEN** a buyer is redirected back to the success URL after payment
- **THEN** the server does not rely on this redirect to unlock the report — it checks
  for a verified payment record before rendering the report

#### Scenario: Cancel redirect
- **WHEN** a buyer cancels at the payment page and is redirected back
- **THEN** the request remains `pending`, no report is generated, and the UI offers
  to retry checkout

#### Scenario: Payment failure
- **WHEN** the provider sends a "payment failed" event
- **THEN** the request status becomes `failed`, no report is generated, and the buyer
  sees a failure message with a retry option

### Requirement: Immutable report snapshot

The system SHALL store a complete snapshot of report inputs, deterministic output,
data state, source references, and generation timestamp at the moment of fulfilment.
This snapshot is permanent and never updated.

#### Scenario: Snapshot captured at fulfilment
- **WHEN** a report is generated after verified payment
- **THEN** the snapshot includes: car facts (make, model, year, mileage, price),
  full cost projection (year-by-year), repair items with costs, longevity score,
  market comparison, data state, source URLs, projection algorithm version, and
  generation timestamp

#### Scenario: Listing later changes
- **WHEN** the underlying car record is updated by a scrape after a report is purchased
- **THEN** the purchaser still sees the original snapshot — the report is frozen at
  purchase time

#### Scenario: Car deleted after purchase
- **WHEN** a car record is removed from the database after a report was purchased
- **THEN** the report remains accessible via its opaque link — the snapshot is
  self-contained and does not require the car record to still exist

#### Scenario: Projection version tracked
- **WHEN** a report is generated
- **THEN** the `projection_version` field records the version identifier of the
  projection algorithm used, so future algorithm changes do not retroactively alter
  purchased reports

### Requirement: Controlled access and delivery

The system SHALL deliver the report via a high-entropy opaque URL sent to the
purchaser's email. Report routes are marked noindex. Access supports expiry and
reissue without requiring user accounts.

#### Scenario: High-entropy access token
- **WHEN** a report is generated
- **THEN** the access URL contains a cryptographically random token of at least 32
  bytes, stored only as a hash in the database

#### Scenario: Email delivery
- **WHEN** a report is generated
- **THEN** an email is sent to the purchaser's email address containing the report
  link, purchase summary, price paid, and generation timestamp

#### Scenario: Valid report link
- **WHEN** a purchaser opens a valid report link
- **THEN** the full rendered report is displayed: car header, at-a-glance stats, repair
  profile, cost projection, data state disclosure, sources, and generation timestamp

#### Scenario: Unpaid report URL
- **WHEN** someone opens a report URL whose payment is not confirmed
- **THEN** the system denies the report content and displays a message directing the
  buyer to complete checkout

#### Scenario: Expired report link
- **WHEN** a report link is opened after its `expires_at` timestamp
- **THEN** the system denies access and offers a reissue option (email re-send)

#### Scenario: Report routes are noindex
- **WHEN** any report URL is rendered
- **THEN** the response includes a `<meta name="robots" content="noindex">` tag and
  `X-Robots-Tag: noindex` header

#### Scenario: Reissue by support
- **WHEN** a purchaser requests a new report link (email re-send)
- **THEN** support can invalidate the old token and issue a new one without creating
  a new payment or report — the snapshot is reused

### Requirement: Operator-visible payment state

The system SHALL log payment lifecycle events and expose them for operational
monitoring without exposing secrets.

#### Scenario: Payment failure logged
- **WHEN** a webhook records a failed payment
- **THEN** an `operations_event` of type `payment_error` with severity `warning` is
  created with the failure reason in `payload_json`

#### Scenario: Webhook anomaly logged
- **WHEN** a webhook arrives with an invalid signature
- **THEN** an `operations_event` of type `webhook_invalid` with severity `error` is
  created

#### Scenario: No secrets in logs
- **WHEN** any operations event is logged
- **THEN** no payment provider secrets, full card numbers, or webhook signing keys
  appear in the payload
