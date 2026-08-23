- [x] Replace inline feed state with `timelessState`.
- [x] Move shared browser helpers and detail save state into `app.js`.
- [x] Merge carousel CSS into the canonical `app.css` entry point.
- [x] Remove page-local scripts where they duplicate app behavior.
- [x] Route all Alpine state containers through the same state-machine factory.
- [x] Run PHP tests and lint/render checks.

## Validation

- `node --check assets/app.js` passed.
- PHP lint passed for `index.php` and all views.
- `tests/e2e_matrix_test.php` passed all routes and report flow.
- Inventory, report, and marketplace test suites passed before the final CSS-only merge.
- VS Code workspace recommends CSS Peek/Intelephense and enables CSS Peek for PHP files.
