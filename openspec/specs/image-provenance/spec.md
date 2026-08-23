# Capability: image-provenance

## Purpose

Distinguish between advert imagery (the actual seller's listing photo) and reference
imagery (a stock/model photo that does not depict the specific vehicle). A feed card
or detail page SHALL show advert media when available, a labeled missing-image state
when not available, and SHALL NOT imply that a reference image depicts the actual
advert. This makes image truth a first-class concern so buyers are never misled
about whether they're looking at the actual car.

## Media States

| State | Meaning | UI treatment |
|---|---|---|
| `advert` | Image provided by the seller showing the actual vehicle | Displayed with "ADVERT" label |
| `reference` | Model/stock photo not of the specific vehicle | Displayed with "REFERENCE" label |
| `verified` | Advert image confirmed to depict the listing | Displayed with "ADVERT" label |
| `unverified` | Advert image not yet verified | Displayed with "ADVERT" label |
| `missing` | No image exists at all | Placeholder with car initials, no image implied |
| `blocked` | Image blocked (copyright, etc.) | Treated as missing |

## Requirements

### Requirement: Advert media preferred
The system SHALL prefer advert media over reference media when both exist. A feed card
or detail hero SHALL show the advert image if any advert media with status
`verified` or `unverified` exists.

#### Scenario: Advert image shown first
- **WHEN** a car has both advert and reference media
- **THEN** the feed card and detail hero display the advert image
- **AND** an "ADVERT" badge is overlaid on the image

#### Scenario: Reference image as fallback
- **WHEN** a car has only reference media (no advert)
- **THEN** the feed card displays the reference image
- **AND** a "REFERENCE" badge is overlaid, indicating it does not depict the actual advert

#### Scenario: Missing image placeholder
- **WHEN** a car has no media records at all
- **THEN** a muted placeholder with the car's initials is shown
- **AND** no image is implied to depict the actual vehicle

#### Scenario: Blocked images excluded
- **WHEN** a car's only advert media has status `blocked`
- **THEN** it is excluded from display
- **AND** the reference image is shown instead (with "REFERENCE" label), or the
  placeholder if no reference exists either

### Requirement: Image metadata tracked
The system SHALL store provenance, status, license note, media type, and position
for every image. Media records are first-class database entities.

#### Scenario: Media stored with provenance
- **WHEN** a scraper or seed imports images
- **THEN** each image is stored with `provenance` (`advert` or `reference`), `status`
  (`verified`, `unverified`, `missing`, or `blocked`), and `media_type` (`image`)

#### Scenario: Position ordering
- **WHEN** a car has multiple images
- **THEN** images are ordered by `position` (0 = primary/hero), then by insertion order

#### Scenario: License tracking
- **WHEN** an image has known licensing restrictions
- **THEN** a `license_note` is stored and the image may be marked `blocked`

### Requirement: Image provenance in API
The API SHALL expose image provenance so clients can make their own truthful
rendering decisions.

#### Scenario: Media array in list response
- **WHEN** a client requests `GET /api/cars`
- **THEN** each car includes a `media` array with objects containing `media_url`,
  `provenance`, `status`, `media_type`, `position`

#### Scenario: Image summary fields
- **WHEN** a client requests `GET /api/cars`
- **THEN** each car includes `image_count`, `has_advert_image`, and `image_provenance`
  (`advert`, `reference`, or null)

### Requirement: Gallery label rendering
Gallery view SHALL render the provenance label directly on the image so a buyer
can distinguish advert from reference at a glance.

#### Scenario: Label on advert image
- **WHEN** a gallery card shows an advert image
- **THEN** a small "ADVERT" label is positioned in the corner of the image

#### Scenario: Label on reference image
- **WHEN** a gallery card shows a reference image
- **THEN** a small "REFERENCE" label is positioned in the corner

### Requirement: Hero image on detail page
The detail page hero SHALL show the highest-priority available image (advert first,
then reference) with appropriate labeling.

#### Scenario: Hero shows advert
- **WHEN** a car has advert media
- **THEN** the detail hero shows the advert image with "ADVERT" label

#### Scenario: Hero shows reference
- **WHEN** a car has only reference media
- **THEN** the detail hero shows the reference image with "REFERENCE" label

#### Scenario: Hero placeholder
- **WHEN** a car has no usable images
- **THEN** the hero area shows a muted placeholder with the car's initials
