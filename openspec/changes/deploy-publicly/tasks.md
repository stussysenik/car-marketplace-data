## 1. Environment-aware config + URLs

- [ ] 1.1 Add `app_url()` helper in `index.php` that returns `APP_URL` env var or `''` when unset
- [ ] 1.2 Add `url($path)` helper that prepends `app_url()` when set, else returns the relative `$path`
- [ ] 1.3 Use `url()` for car detail links in `views/home.php` cards and `views/car.php` API callout

## 2. Health endpoint

- [ ] 2.1 Add `/health` route to `index.php` front controller returning HTTP 200 JSON `{"status":"ok","cars":<count>}`
- [ ] 2.2 Make `/health` return a non-ok status payload when `data/cars.json` is missing or malformed

## 3. Deploy packaging

- [ ] 3.1 Add a minimal `Dockerfile` (PHP 8.x, document root, `php -S 0.0.0.0:8080`) matching local dev
- [ ] 3.2 Add a `README.md` deploy section documenting both `php -S` local and the one-command deploy

## 4. Verify

- [ ] 4.1 Run locally with `APP_URL` set and confirm car links + API callout are absolute
- [ ] 4.2 Run locally without `APP_URL` and confirm links are relative
- [ ] 4.3 `curl /health` returns 200 with correct car count
- [ ] 4.4 `curl /health` with broken data returns non-ok status
