# ADR-011: Marketing Website Feed

**Status:** Accepted
**Date:** 2026-12-13

## Context

Dozo Stays has a separate marketing website (repo `dozo-stays-website`, React + Vite, static hosting). It used to hard-code its properties, prices and photos, so every change made in the app had to be copied into the website by hand and redeployed. Photos were the worst case: an owner replacing a listing photo in the app saw no change on the website.

[ADR-006](006-api-strategy.md) keeps the HTTP layer Inertia-first until "a genuine external consumer appears". The marketing website is that consumer. Its needs are narrow:

- read-only, public data that the storefront (`/`, `/listings/{slug}`) already shows to anonymous visitors;
- fetched from a browser on another origin, without cookies;
- section images (hero, lifestyle tiles, kitchen) that are not tied to any listing.

Alternatives considered:

- **Build-time export** (the website pulls data during its build): changes need a website redeploy, which is exactly the problem.
- **Embed the Inertia storefront in the website**: two designs and two navigation shells on one page.
- **Token-authenticated API, as ADR-006 anticipated**: a token shipped to every browser is not a secret, so it adds ceremony without protection for data that is already public.

## Decision

We will expose a small, versioned, **read-only, unauthenticated** feed under `/api/v1/website/`:

| Route | Returns |
| ----- | ------- |
| `GET /api/v1/website/site` | public business name, currency, app links (login, apply, storefront), and a URL (or `null`) per `WebsiteImageSlot` |
| `GET /api/v1/website/listings` | every publicly visible listing, as built by `PublicListingCatalog`, plus `links.apply` / `links.storefront` and per-room-type apply links |
| `GET /api/v1/website/listings/{public_slug}` | one listing (404 when not publicly visible) |

- Payloads come from `App\Services\Listings\PublicListingCatalog`, the same builder the Inertia storefront uses, so the feed can never show more than the storefront does (no ids, phones or drafts).
- Image URLs are **content-versioned** (`?v=` from the stored file path). Replacing a photo in place keeps its media id but yields a new URL. Responses use `Cache-Control: max-age=0` plus an ETag, so browsers revalidate cheaply and see changes on the next fetch.
- CORS applies only to `api/v1/website/*`, GET only, no credentials. `CORS_ALLOWED_ORIGINS` narrows it to the website's origin(s).
- Section images are owner-managed under **Public Portal → Website** and stored like the other branding assets (`website_image_*` settings, served by `branding.asset`). An empty slot returns `null`, and the website keeps its bundled image.
- Requests are rate-limited (120/min per IP).
- The feed leaves out photos and section images whose files are gone from a local disk (`App\Services\Media\StoredFiles`), so a host that loses uploads on restart never publishes a broken image. On object storage (S3, R2), files are trusted rather than checked, to avoid a network round trip per image on every feed request.
- A photo URL whose `?v=` names the current file is cacheable for a day; any other photo URL stays `no-store`.

ADR-006 still governs everything else. The guard test that keeps `/api/v1/listings*` unrouted stays in place, so new public endpoints still need a deliberate decision.

## Consequences

- Photo, publication, price and section-image changes in the app appear on the website without a rebuild. The website also polls, so an open tab updates within about a minute.
- The feed's shape is now a contract with the website. Changes to `PublicListingCatalog` output must stay backward compatible or be versioned (`/api/v2/website`).
- The website degrades to its bundled content when the app is unreachable or slow (it stops waiting after 8 s), and swaps in a bundled image for any app image that fails to load. The app is therefore no longer a hard dependency for the website to render.
- Uploads must live on persistent storage for the website to keep its photos: a volume on a VPS, or an S3-compatible bucket on hosts without a persistent disk.
- Anyone can script against the feed. That is acceptable because the same data is already on the public storefront.
- **Revisit trigger:** a consumer needing write access or non-public data (mobile app, partner integration). That needs real authentication and a new ADR.
