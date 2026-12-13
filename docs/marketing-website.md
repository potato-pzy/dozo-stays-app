# Marketing Website Integration

The public marketing website lives in its own repo (`dozo-stays-website`: React, Vite, static hosting). It no longer hard-codes stays. It reads them, and its section images, from this app at runtime. The decision and its trade-offs are in [ADR-011](architecture/adr/011-marketing-website-feed.md).

```
dozo-stays-website (browser)                 Dozo Stays app (this repo)
────────────────────────────                 ──────────────────────────
Home / Stays / Stay details  ── GET ──▶  /api/v1/website/site       names, links, section images
                             ── GET ──▶  /api/v1/website/listings   published listings + photos + prices
<img src=…>                  ── GET ──▶  /listings/media/{id}?v=…   property & room-type photos
                                         /branding/website-*?v=…    section images
Book Now / Schedule a Visit  ── link ─▶  /apply?property=…&unit_type=…[&intent=visit]
Login / Resident Portal      ── link ─▶  /login
```

## What the owner controls in the app

| Change in the app | Where | Shows on the website |
| ----------------- | ----- | -------------------- |
| Publish / unpublish a property or room type | Property → Listing | Stay appears in or disappears from Home, Stays and its detail page |
| Add, replace, reorder or delete property photos | Property → Listing → Manage photos | Card image (cover = first photo), detail gallery |
| Room-type photos, rates, availability | Property → Unit types | Room cards, "from" prices (monthly rate preferred), "Beds available" / "Fully booked" |
| Section images (hero, 4 lifestyle tiles, 2 dishes, kitchen banner) | Public Portal → Website | Homepage and Chef's Table. "Restore default" returns to the website's bundled image |
| Public business name | Public Portal → SEO & Sharing | Property-manager line on detail pages |

An open website tab re-checks the feed every 30 seconds (`VITE_REFRESH_MS`) and whenever the tab regains focus. Hidden tabs don't check at all. No reload or website redeploy is needed.

Image URLs carry a content version (`?v=`), so a replaced photo gets a new URL. A photo URL that names the current file is cached for a day; any other photo URL is never cached.

## When something goes wrong

| Situation | What visitors see |
| --------- | ----------------- |
| A published stay has no photos | One of the website's bundled house photos |
| A section-image slot is empty | The website's bundled image |
| A photo's file is gone from storage (e.g. a host without a persistent disk restarted) | The feed leaves it out; the next photo, or the bundled image, takes its place |
| An image from the app fails to load for any other reason | The website swaps in its bundled image |
| The app is slow to answer (e.g. a sleeping host waking up) | After 8 s (`VITE_FETCH_TIMEOUT_MS`) the bundled sample stays appear; live stays replace them as soon as the app answers (retried every 10 s) |
| The app is unreachable | The bundled sample stays, marked "sample listings". Book Now and Login still point at the app |

The website only shows an "advance" amount and "Nearby" places on its sample stays, because the app doesn't publish either.

## Production checklist

App:

- **Keep uploads on persistent storage.** On a VPS, `compose.production.yaml` already mounts a volume. Hosts without a persistent disk (Render's free plan) lose uploads on every restart, so set an S3-compatible bucket (`AWS_BUCKET` and the other `AWS_*` values; see `.env.example`). With `FILESYSTEM_DISK` unset, a configured bucket is used automatically. Files are served through the app, so the bucket can stay private.
- On an existing Render service, delete any `FILESYSTEM_DISK=local` value left in the dashboard, or set it to `s3`, so the bucket takes effect.
- Set `CORS_ALLOWED_ORIGINS` to the website's origin (the default `*` also works, because the feed is public and read-only), and set `WEBSITE_URL`.
- The feed allows 120 requests per minute per visitor IP. Each open tab makes 2 requests per check (normally every 30 s).

Website:

- `.env.production` holds `VITE_APP_URL` (the deployed app, currently `https://dozo-stays-demo.onrender.com`). `pnpm build`, and so `figma make deploy`, reads it.
- A production build fails if `VITE_APP_URL` is missing or isn't an http(s) URL, so the site can never ship pointing at localhost.

## Configuration

App (`.env`):

```dotenv
WEBSITE_URL=https://www.example.com          # shown as "Open website" in Public Portal → Website
CORS_ALLOWED_ORIGINS=https://www.example.com # comma-separated; "*" (default) allows any origin
```

Website (`.env`, read at build time):

```dotenv
VITE_APP_URL=https://app.example.com         # this app's public URL
VITE_REFRESH_MS=30000
```

## Running both locally

```bash
# App (this repo): Postgres + demo data, served on :8080
php artisan migrate:fresh --seed
php artisan serve --port=8080

# Website (dozo-stays-website): on :8443, pointed at the app
VITE_APP_URL=http://localhost:8080 pnpm dev
```

## Tests

- `tests/Feature/WebsiteFeedTest.php` (Pest) covers the feed contract: listing visibility, photo add / replace / reorder / delete, section-image upload / replace / restore, files missing from storage, photo caching, object-storage handling, ETag revalidation, CORS, owner-only access, and the `/apply` deep links.
- `e2e/website/website-integration.website.ts` (Playwright) drives both running systems in a real browser. See [`e2e/website/README.md`](../e2e/website/README.md).
