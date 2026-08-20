# Capability: public-deploy

## ADDED Requirements

### Requirement: One-command public deploy
The system SHALL be deployable to a public URL with a single command, running the same
PHP artifact used in local development.

#### Scenario: Deploy from a clean checkout
- **WHEN** a user runs the documented one-command deploy from a clean checkout
- **THEN** the app is reachable at a public `https://` URL serving the listing, car
  detail, and JSON API.

#### Scenario: Local and deployed artifacts are identical
- **WHEN** the same codebase runs via `php -S` locally and via the deploy command
- **THEN** behavior is identical except for URL generation (relative locally, absolute
  when deployed).

### Requirement: Environment-aware URL generation
The system SHALL emit absolute URLs for car detail links and the API callout when
deployed, and relative URLs in local development, controlled by a single `APP_URL`
environment variable.

#### Scenario: Deployed with APP_URL set
- **WHEN** `APP_URL` is set (e.g. `https://timeless.fly.dev`)
- **THEN** car detail links and the API callout render as absolute URLs under that host.

#### Scenario: Local development without APP_URL
- **WHEN** `APP_URL` is unset
- **THEN** car detail links and the API callout render as relative URLs
  (e.g. `/car.php?id=...`).

### Requirement: Health endpoint
The system SHALL expose a `/health` endpoint returning HTTP 200 with a JSON payload
that includes the loaded car count, proving the data path is readable.

#### Scenario: Healthy deployment
- **WHEN** a client requests `/health` after a successful deploy
- **THEN** the response is HTTP 200 with `{"status":"ok","cars":<count>}` and count
  matches the number of cars in `data/cars.json`.

#### Scenario: Missing or unreadable data file
- **WHEN** `data/cars.json` is missing or malformed and a client requests `/health`
- **THEN** the response reports a non-ok status so the uptime check fails visibly.

### Requirement: Zero new runtime dependencies
The deploy SHALL NOT introduce new runtime dependencies; assets (Tachyons, htmx,
Alpine) SHALL remain loaded from the CDN.

#### Scenario: Deployed asset loading
- **WHEN** the app is loaded from the public URL
- **THEN** all CSS and JS load from the same CDN URLs as local development and the app
  functions without a build step.

### Requirement: Run-anywhere portability
The app SHALL run anywhere PHP 8.x is available, without code changes, reading all
configuration from environment variables.

#### Scenario: Run on a generic PHP host
- **WHEN** a user points any PHP 8.x server (built-in, php-fpm+nginx) at the project
  root
- **THEN** the app serves correctly, using `APP_URL` if set and relative URLs otherwise.
