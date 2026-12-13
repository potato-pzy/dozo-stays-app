# Website ↔ app integration tests

Real-browser tests across both systems: the marketing website (repo `dozo-stays-website`) and this app. They need both running, with the app's demo data seeded.

```bash
# 1. App on :8080 with demo data (Postgres configured in .env)
php artisan migrate:fresh --seed
php artisan serve --host=127.0.0.1 --port=8080

#    Let the website origin read the feed:
#    CORS_ALLOWED_ORIGINS=http://localhost:8443  (or leave unset for "*")

# 2. Website on :8443, built against the app (in dozo-stays-website)
VITE_APP_URL=http://localhost:8080 VITE_REFRESH_MS=4000 VITE_FETCH_TIMEOUT_MS=3000 pnpm build
npx vite preview --host localhost --port 8443

# 3. Run (from this repo)
npx playwright test -c playwright.website.config.ts
```

The short refresh and timeout make the tests fast; the "slow app" and "hidden tab" tests rely on them.

Options:

- `APP_URL`, `WEBSITE_URL`, `OWNER_EMAIL`, `OWNER_PASSWORD`
- `CHROMIUM_PATH`: use an already-installed Chromium instead of `npx playwright install`
- `STORAGE=s3`: the app is storing uploads in a bucket. This skips the one test that deletes a file from the local disk.
- `WEBSITE_SCREENSHOTS=<dir>`: also save desktop and phone screenshots of every website page

To run against object storage, start any S3-compatible server and give the app `AWS_BUCKET`, `AWS_ENDPOINT`, `AWS_USE_PATH_STYLE_ENDPOINT=true` and credentials, with `FILESYSTEM_DISK` empty. For example, SeaweedFS: `podman run -p 127.0.0.1:8333:8333 docker.io/chrislusf/seaweedfs server -s3 -s3.port=8333`.

The tests change real data in the app: they add and remove photos, toggle amenities, upload and restore section images, unpublish and re-publish "Greenview Residency", and submit one application. Each test restores what it changed, except that submitted applications remain.

Files ending in `.website.ts` are deliberately not matched by the main `playwright.config.ts`.
