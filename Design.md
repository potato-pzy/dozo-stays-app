# Design.md — Dozo Stays (figma-make-app)

> Detailed design + architecture document for the whole project.
> Generated from source inspection on 2026-09-25. Codebase root: `/home/potato/Documents/Build Frame`.

---

## 1. Product Overview

**Name:** Dozo Stays
**Tagline:** “Your premium PG in Bangalore.”
**Category:** Premium PG / Co-living discovery + booking marketing site for Bangalore.

**Elevator pitch:**
Dozo Stays is a long-term PG and co-living network in Bangalore aimed at students and young professionals. The site markets design-led houses near tech parks/colleges, chef-served food (“Chef’s Table”), community rituals, transparent pricing, and trust signals (2,000+ residents, “Best Co-living Spaces 2024”, 4.9 rating, zero brokerage).

**Target users:**
- Students / first-jobbers (budget: ₹9.5k–₹15k/mo)
- Working professionals (₹15k–₹25k/mo, studios/lofts)
- Women seeking safe “Ladies Only” residences
- Short-stay vs long-term renters

**Core jobs-to-be-done:**
1. Discover houses (`/stays`) → view details (`/stays/:id`) → book / schedule visit.
2. Understand food proposition (`/chefs-table` weekly menu).
3. Understand co-living lifestyle (`/co-living`).
4. Understand brand/trust (`/about`).
5. Authenticate via mobile OTP / Google (`/login`).

**Current scope:** Frontend-only marketing + listing UI. No backend, no real auth, no payment, no CMS. All data is static in code + local images + Unsplash hotlinks.

---

## 2. Tech Stack

| Layer | Choice | Notes |
|---|---|---|
| UI | React 19 + React DOM 19 | Functional components, hooks only |
| Routing | `react-router-dom` v7 (`HashRouter`) | Hash routing for Figma preview iframe compatibility |
| Styling | Tailwind CSS v4 via `@tailwindcss/vite` | Utility-first, no tailwind.config; theme via arbitrary values |
| Icons | `lucide-react` ^1.47.0 | `MapPin, Wifi, UtensilsCrossed, Dumbbell, ShieldCheck, Users, Leaf, Coffee…` + inline SVGs |
| Build | Vite 8 + `@vitejs/plugin-react` | Dev on `$PORT` (default 8443), `0.0.0.0`, HMR |
| Language | TypeScript 5.7, `strict: true`, `jsx: react-jsx` | Path alias `@` → `./src` |
| Fonts | Figma-hosted `woff2` via `@font-face` in `src/index.css` | Playfair Display (Regular + Italic), Plus Jakarta Sans (Regular, Bold, Italic) |
| Formatting | `oxfmt` (`pnpm format` / `npm run format`) |  |
| Toolchain | `.mise.toml`: Node 22, pnpm 10.34.3 |  |
| Platform | Figma Make (`vite.config.ts` Figma plugins + `.figma/make/site.json`) | Title/description/robots/meta injection, error-overlay replay, refresh-boundary fallback, kit plugin |
| Images | Local `src/img/*` (bundled) + `public/assets/*` (legacy Figma export) + Unsplash CDN (`images.unsplash.com`) + `pravatar.cc` / `i.pravatar.cc` | Mixed strategy — see §9 |

**Scripts (`package.json`):**

```json
{
  "dev": "vite",
  "build": "vite build",
  "preview": "vite preview",
  "format": "oxfmt"
}
```

---

## 3. Project Structure

```
/
├── index.html                  # Vite shell, #root, figma: slots (lang/title/head/body)
├── vite.config.ts              # react + tailwind + 4 figma plugins, @ alias, server config
├── tsconfig.json               # ES2020, bundler resolution, @/* paths, strict
├── package.json / pnpm-lock.yaml
├── .mise.toml                  # node 22, pnpm 10.34.3
├── public/                     # Hashed Figma-exported assets (d805a.png, *.svg…)
├── src/
│   ├── main.tsx                # ReactDOM.createRoot → <App/> + index.css, StrictMode
│   ├── index.css               # @import 'tailwindcss', menu-day-progress keyframes,
│   │                           #   antialiasing, smooth scroll, 5× @font-face
│   ├── App.tsx                 # AppShell (navbar/mobile menu) + Home page + <Routes>
│   ├── Properties.tsx          # /stays — search hero + filters sidebar + grid + pagination + footer
│   ├── PropertyDetails.tsx     # /stays/:id — gallery + tabs + booking card + lightbox + footer
│   ├── ChefsTable.tsx          # /chefs-table — hero + auto-play weekly menu carousel + values + CTA + footer
│   ├── CoLiving.tsx            # /co-living — hero + stats + explainer + spaces + rituals + amenities + testimonials + CTA + footer
│   ├── About.tsx               # /about — hero + stats + story + values + milestones + team + principles + CTA + footer
│   ├── Login.tsx               # /login — split-screen auth (OTP mock + Google mock) + footer
│   ├── data/properties.ts      # Property/ RoomType types, 9 properties, roomsFor(), formatINR()
│   ├── img/
│   │   ├── Hero section image .png
│   │   ├── Houses/House1.png, House 2.png, House 3.png, House4.png, House5.png, House6.png
│   │   ├── productive & peace/dining.png, bedroom.png, lock.png, coworking.png (+ 4 long-hash PNGs)
│   │   └── Chef served/dosa.png, dal.png, Background.png (+ 2 long-hash PNGs + 1 PDF)
│   └── vite-env.d.ts
├── loginpage.html / New Text*.txt  # Stray / scratch files, not wired to build
├── dist/                       # Build output (git-ignored conceptually)
└── .figma/make/site.json       # Figma site meta (currently generic frame placeholder text, robots.index=false)
```

**Entry flow:** `index.html` → `src/main.tsx` → `src/App.tsx` (`HashRouter` → `ScrollToTop` + `AppShell`).

---

## 4. Information Architecture & Routing

Router: `HashRouter` in `App()` (`src/App.tsx:1116-1123`). `ScrollToTop` resets scroll on `pathname` change.

| Route | Component | File | Purpose |
|---|---|---|---|
| `/` | Home (inline in `AppShell` Routes) | `src/App.tsx:267-1113` | Hero + collection + lifestyle + kitchen + trust + CTA + footer |
| `/stays` | `PropertiesPage` | `src/Properties.tsx` | Search + filters + 9-card grid + pagination |
| `/stays/:id` | `PropertyDetails` | `src/PropertyDetails.tsx` | Gallery + tabs (Overview/Amenities/Food/House Rules/Nearby) + sticky booking card |
| `/chefs-table` | `ChefsTable` | `src/ChefsTable.tsx` | Weekly food menu (Mon–Sun carousel, autoplay 6s) |
| `/co-living` | `CoLiving` | `src/CoLiving.tsx` | Co-living explainer, spaces, rituals, amenities, testimonials |
| `/about` | `About` | `src/About.tsx` | Brand story, milestones 2019–2024, team, principles |
| `/login` | `Login` | `src/Login.tsx` | Sign In / Sign Up OTP mock |
| `*` | `<Navigate to="/" replace/>` | `src/App.tsx:1110` | Fallback |

**Navigation (`AppShell`, `src/App.tsx:98-264`):**
- Fixed `h-16` header, `z-50`, white → `white/80 backdrop-blur-xl` after `scrollY > 10`.
- Logo “Dozo Stays” → `navigate("/")`.
- Desktop (`md+`): pill nav — Properties (`/stays`), Chef's Table (`/chefs-table`), Co-Living (`/co-living`), About (`/about`). Active = `text-[#3d5a00] bg-[#cdea2e]/20`.
- Right: `Login` (→ `/login`, `sm+`), `Book Now` (lime pill, no-op), mobile hamburger (`Menu`/`X`).
- Mobile menu: full-screen scrim + dropdown panel under header, locks `body.overflow`, closes on nav.
- Nav uses `e.preventDefault() + navigate(to)` with `href="#/…"` fallback for hash-router deep-linking.

---

## 5. Data Model

Defined in `src/data/properties.ts:11-36`.

```ts
type RoomType = {
  name: string;          // "Single Bed" | "Shared Bed" | "Double Room"
  sub: string;           // "Ultimate Privacy" | "Twin Sharing (2-Pax)" | …
  features: [string, string];
  price: number;         // INR/mo
  icon: "single" | "shared" | "double";
}

type Property = {
  id: number;            // 1..9
  name: string;
  location: string;      // short, e.g. "HSR Layout, Sector 2"
  address: string;       // full, e.g. "Sector 2, HSR Layout, Bengaluru"
  price: number;         // starts-from
  badge: "CO-LIVING" | "LADIES ONLY";
  badgeColor: string;    // "bg-[#434b00]" | "bg-[#bb0018]"
  badgeType: "coliving" | "ladies";
  amenities: string[];   // subset of wifi|food|power|screen|gym|cctv|laundry|building
  image: string;         // card hero (imported)
  gallery: string[];     // [exterior, interior, interior] (3 images)
  manager: string;       // e.g. "Rajesh Kumar"
  overview: string;
  rooms: RoomType[];     // generated by roomsFor(base)
}
```

**Helpers:**
- `roomsFor(base)`: Single = `base`, Shared ≈ 65.5% rounded to ₹100, Double ≈ 124% rounded to ₹100.
- `formatINR(n)` → `₹12,000` via `toLocaleString("en-IN")`.

**Seed data (9 properties):**

| id | Name | Location | Price | Type |
|---|---|---|---|---|
| 1 | The Urban Oasis | HSR Layout, Sector 2 | ₹14,500 | Co-living |
| 2 | Flora Residences | Koramangala 4th Block | ₹12,000 | Ladies |
| 3 | The Nexus Hub | Indiranagar, 100ft Road | ₹18,900 | Co-living |
| 4 | Evolve Living | BTM Layout 2nd Stage | ₹9,500 | Co-living |
| 5 | Serene Heights | Whitefield, EPIP Zone | ₹15,000 | Ladies |
| 6 | Common Ground | JP Nagar, 4th Phase | ₹11,800 | Co-living |
| 7 | The Willow House | HSR Layout | ₹18,000 | Co-living (Trending, home-card) |
| 8 | Skyline Studios | Indiranagar | ₹25,000 | Co-living (home-card) |
| 9 | The Heritage Loft | Koramangala | ₹15,000 | Co-living (New Opening, home-card) |

IDs 7–9 are the three “Curation of Comfort” cards on Home and link to `/stays/7|8|9`.

**Other static datasets (hardcoded in components):**
- `ChefsTable.tsx:37-234` — `weeklyMenu: DayMenu[7]`, each with 3 `Meal`s (Breakfast/Lunch/Dinner + time + desc + image). Mix of local (`dosa.png`, `dal.png`) + Unsplash.
- `PropertyDetails.tsx:92-139` — `foodMenu[3]`, `houseRules[5]`, `nearby[5]`.
- `CoLiving.tsx:26-142` — `spaces[3]`, `amenities[8]`, `rituals[4]`, `testimonials[3]`, `stats[4]`.
- `About.tsx:22-118` — `stats[4]`, `values[4]`, `milestones[4]`, `team[4]`, `principles[3]`.

---

## 6. Page-by-Page Design

### 6.1 Global Shell — Navbar / Mobile Menu / Footer

**Navbar (`AppShell`):**
- Layout: `max-w-[1280px]`, `px-6 lg:px-10`, logo left, pill nav center (desktop), Login + Book Now right.
- Interaction: scroll-blur, active-pill highlighting via `location.pathname.startsWith(...)`, mobile drawer with scrim + slide-down panel.
- Tokens: bg white / white/80, text `#1b1c1c` / `#3d3f33`, accent lime `#cdea2e` / `#c7d92c`, active text `#3d5a00`.

**Footer (duplicated in every page component — not extracted):**
- `bg-[#1b1c1c]`, `px-10 py-20`, `max-w-[1280px]`.
- Grid: brand col-span-2 (lime “Dozo Stays”, gray blurb, 3 social circles: FB/IG/TW) + Platform links (Privacy, Terms, Resident Portal, Contact) + Stay Connected (Newsroom, Careers, Partnerships, Instagram).
- Bottom bar: `border-t white/8`, `© 2024 Dozo Stays` + `Made with ♥…`.
- All links are `href="#"` placeholders.

> Design debt: footer is copy-pasted 6×. Should be a shared `<Footer/>`.

### 6.2 Home (`/` — inside `App.tsx`)

Sections in order:

1. **Hero** — 2-col grid (`lg:grid-cols-2`), `bg-white`, `min-h-[94vh]`, `pt-16`.
   - Left: Playfair `Your premium` (regular, `#161616`) + `PG in / Bangalore.` (italic, `#677400`), `clamp(52px,6vw,84px)`. Subcopy (Jakarta, `#55574a`). CTAs: lime pill “Explore Stays →” + outline “Our Story”.
   - Right: `h-[540-680px]` rounded-16 image (`Hero section image .png`) + floating trust card (“Trusted by 2,000+ residents”, “Voted Best Co-living 2024”).
2. **Property Showcase** — `bg-[#f6f3f2]`, eyebrow `OUR COLLECTION`, title “Curation of Comfort”, prev/next chevron buttons (decorative), 3 cards (Willow/Skyline/Heritage). Card: image `h-64` + badges (Trending/New Opening black pill + price lime pill) + name + MapPin location + 2 amenity icons + outline “View Details” → `/stays/7|8|9`. Hover: `-translate-y-1` + deep shadow + image scale 1.04.
3. **Lifestyle & Amenities** — “Productivity, and Peace.” + 2×2 feature grid (200Mbps WiFi, Weekly Housekeeping, 24/7 Security, Resident Community) with `#eae8e7` icon tiles + staggered 4-image mosaic (`dining/bedroom/lock/coworking.png`) with lime blur glow.
4. **Kitchen / Chef (dark)** — `bg-[#1b1c1c]`. Heading “Home style, chef-served.” + “Today's Menu” glass card (2 meals: Ghee Roast Dosa, Dal Tadka) + banner image with chef quote + 2 info cards (Zero-Waste Goal, Artisan Barista). CTA → `/chefs-table`.
5. **Trust & Transparency** — “Run Properly, Lived Happily.” + 3 cards (Verified Documents, Transparent Pricing, Real Policies).
6. **Final CTA** — dark rounded-24 panel, “Ready to find your sanctuary?”, lime “Schedule a Tour” + white “Call an Agent” (both no-op).
7. **Footer.**

Dead code note: top of `App.tsx:47-88` defines `assetPathPrefix` + ~38 `img*` constants pointing to `/assets/*` — unused (actual renders use `src/img` imports). Legacy from Figma export.

### 6.3 Properties (`/stays` — `Properties.tsx`)

- **Search hero:** `bg-[#c7d92c]` bar with “Find Your Stay / Verified PGs” + white pill search (locality input + “Co-Living PG” dropdown stub + gradient Search button `c7d92c → ffc29a`).
- **Layout:** sidebar (`lg:w-[260px]`) + listing grid.
- **Sidebar filters (local `useState`, Apply is visual only):** Location select stub, PG Type checkboxes (co-living/ladies), Price Range (static ₹8,500–₹25,000 slider dot), Amenities checkboxes (wifi/food/power/cctv), Availability pills (Available Now/Short Stay/Long Term), gradient “Apply Filters”, “Clear All” reset.
- **Sort bar:** “Showing 12 properties in Bangalore” (hardcoded 12, actually 9 rendered) + “Sort by: Recommended” stub.
- **Cards:** white rounded-xl, `h-[160px]` image + badge pill + heart save button, name + location + amenity icons, `STARTS FROM ₹X/mo` + outline “View Details” → `/stays/:id`.
- **Pagination:** pill bar 1·2·3 … 12, `currentPage` state only (no slicing).
- **Footer** (dark, same pattern).

Gaps: search/filter/sort/pagination are non-functional UI; count mismatch (12 vs 9).

### 6.4 Property Details (`/stays/:id` — `PropertyDetails.tsx`)

- **Breadcrumbs:** Home › Properties › {name}.
- **Gallery:** main 65% + 2 thumbs; click thumb swaps `mainPhoto`; “View All Photos” opens full-screen lightbox (`bg-black/85`, grid of `gallery`, X close). Invalid id → `<Navigate to="/stays"/>`.
- **Header:** badge pill (Co-Living/Ladies) + red “Beds Available” dot, name, address.
- **Tabs:** Overview | Amenities | Food Menu | House Rules | Nearby (underline active `#434b00`).
  - Overview: prose + Playfair italic property name + 3 selectable room cards (Single/Shared/Double, price, Select/Selected).
  - Amenities: property amenities + Weekly Housekeeping + Attached Bath.
  - Food Menu: Breakfast/Lunch/Dinner rows with times.
  - House Rules: 5 rows (no smoking, guests till 9pm, quiet 10pm–7am, no pets, keep clean).
  - Nearby: Metro 0.6km, Tech Park 1.2km, Mall 0.9km, Hospital 1.5km, Café 0.4km.
- **Sticky booking card (`lg:w-[403px]`, `lg:sticky top-24`):** price/mo + advance (35% rounded), Short/Long toggle, move-in date input, “Zero brokerage guarantee” banner, gradient “Book Now” + outline “Schedule a Visit” (no-ops), manager row (initials avatar + WhatsApp/Call buttons).
- **Footer + lightbox.**

Pricing logic: `bookingPrice = rooms[selectedRoom].price`, `advance = 35%`.

### 6.5 Chef’s Table (`/chefs-table` — `ChefsTable.tsx`)

- **Dark hero:** eyebrow “The Kitchen at Dozo”, Playfair “Home style, every day.”, pills (Fresh Daily / Zero-Waste / Locally Sourced), hero food image + quote overlay.
- **Weekly menu carousel (signature interaction):**
  - Day pills Mon–Sun (`weeklyMenu`), today dot (computed `(getDay()+6)%7`), prev/next chevrons.
  - Track: `flex` + `translateX(-activeDay*100%)`, 700ms `cubic-bezier(0.22,1,0.36,1)`; jump-cut disables animation for non-adjacent days.
  - Each day: fixed header (Day NN/07 + note + full name + “Today” badge) + 3 meal cards (image, Breakfast/Lunch/Dinner icon pill, time pill, name, desc, rating dots).
  - Autoplay: `AUTOPLAY_MS = 6000`, `setTimeout` advance, pauses on hover (`onMouseEnter/Leave`), bottom progress bar (`.menu-day-progress` 6s linear, `prefers-reduced-motion` disabled).
- **Kitchen Values:** “Sourced right, cooked with care.” + 3 tiles (Zero-Waste, Daily Fresh Prep, Chef-Served) + 4-image mosaic.
- **Final CTA:** bg-image panel “Taste the week with us.” + Schedule Tour / Explore Stays.
- **Footer.**

### 6.6 Co-Living (`/co-living` — `CoLiving.tsx`)

- Dark hero (“Live together, grow alone.”) + stats band (2,000+ / 12 houses / 4.9 / 48h).
- “More than a PG. A way of living.” + 3 minis (Prime Locations, Zero Chores, Real Community) + mosaic.
- “Rooms that feel like yours”: 3 space cards (Private ₹15k Most Popular, Shared ₹12k Best Value, Studio ₹22k New) → `/stays`.
- Inset panel “Community rituals”: Mon Fresh Start / Wed Co-Working / Fri Community Night / Sun Slow Sundays.
- “Amenities that make life effortless”: 8 tiles (WiFi, Community, Housekeeping, Security, Lounge, Fitness, Laundry, Creative Studio).
- Dark testimonials: 3 quotes (Ananya/Karthik/Sara) with 5-dot rating.
- CTA “Your room is waiting.” + footer.

### 6.7 About (`/about` — `About.tsx`)

- Dark hero (“Built for how, you actually live.”) + stats (2019 / 12 / 2,000+ / 96%).
- Story (“From one house to a movement.”) + 3 minis (Resident Obsessed, Design Led, Built to Last) + mosaic.
- Values grid (Home First, Designed Intent, Live Lighter, Run Properly).
- Inset milestones (2019 first house → 2021 community → 2023 across Bangalore → 2024 2,000+).
- Team grid (Meera CEO, Arjun Design, Priya Community, Rohan Chef) with Unsplash portraits.
- Dark principles band (People over rooms, Location with intent, No fine print).
- CTA “Come see it for yourself.” + footer.

### 6.8 Login (`/login` — `Login.tsx`)

Split-screen:
- **Left (`bg-[#c7d92c]`, `lg:sticky`):** “Dozo Stays”, Playfair italic “Your new home is just a step away.”, 3-card fanned stack (Urban Oasis ₹8,500 / Zen Heights ₹12,200 / Skyline ₹15,000), avatar row (`pravatar.cc`) “2,000+ verified residents”.
- **Right:** “Welcome to Dozo Stays”, Sign In/Sign Up pill tabs, conditional fields (Sign Up adds Full Name + Email), Mobile +91 input (numeric, max 10), inline validation (`shake` → red border + timed error), gradient submit (“Send OTP” / “Create Account” → success “OTP sent ✓” / “Account created ✓”), OR divider, Google button (mock 1.5s “Redirecting…”), Terms footer, “Back to home”.
- No real auth; all state is local `useState`.

---

## 7. Design System

### 7.1 Colors

| Token | Hex | Usage |
|---|---|---|
| Lime primary | `#c7d92c` / `#cdea2e` / `#dbee41` | CTAs, badges, active pills, progress, accents |
| Lime dark text | `#434b00` / `#545d00` / `#5a6400` / `#677400` / `#6b7a00` | Text on lime, prices, icons |
| Ink | `#1b1c1c` | Headings, body strong, dark sections |
| Cream bg | `#fbf9f8` / `#fcfaed` / `#f6f3f2` / `#f6f4e8` | Page backgrounds, cards |
| Muted text | `#474839` / `#464834` / `#55574a` / `#6b6d60` / `#9a9b93` | Secondary copy |
| Borders | `#c8c8b4` / `#c7c8ae` / `#eae8e7` / `black/4-6%` | Inputs, dividers, cards |
| Dark surface | `#1b1c1c` | Hero/CTA/testimonial bands, footer |
| Accent red | `#bb0018` | Ladies badge, availability dot |
| Gradient CTA | `#c7d92c → #ffc29a` | Search, Book Now, Submit |
| Error | `#ef4444` | Login validation |

### 7.2 Typography

- **Display:** `Playfair Display` Regular (headlines) + Italic (accent line, e.g. “PG in Bangalore”, “chef-served”, property names). Sizes `clamp(32-84px)`, tracking `-0.5 to -1.5px`.
- **Body/UI:** `Plus Jakarta Sans` Regular (default), Bold (titles/prices), Italic (quotes). Sizes 11–19px, uppercase eyebrows `tracking 1.6px`.
- Loaded via 5 `@font-face` rules pointing to `static.figma.com` woff2. Family names include colonWeight suffix (`'Plus_Jakarta_Sans:Regular'`) — referenced verbatim in Tailwind arbitrary `font-[...]` classes.

### 7.3 Spacing / Layout / Radius / Shadow

- Container: `max-w-[1280px]` (hero/listings) or `[1200px]` (search), `px-6 lg:px-10`, section `py-20/24`.
- Radius: pills `rounded-full`, cards `12/16/20/24/28px`, inputs `12px`.
- Shadows: card `0_2-4px…05-.08`, hover lift `0_16-32px`, hero image `0_32px_80px_-24px`, CTA `0_32px_80px_-16px`.
- Motion: `transition-all 200-300ms`, hover `-translate-y-0.5/1`, image `scale 1.03-1.05`, button `active:scale-[0.97]`, carousel 700ms expo-out, menu progress 6s linear.

### 7.4 Reusable Patterns (implicit, not components)

- Eyebrow + Playfair title + Jakarta body section header.
- Dark band with lime blur glow (`bg-[rgba(199,217,44,0.06-08)] blur-[60-90px]`).
- Glass card on dark (`white/5-10 + border white/12-20 + backdrop-blur`).
- Price pill (lime) + status pill (black) on images.
- Icon tile (`#eae8e7` light / `white/8` dark, rounded-16).
- Final CTA panel (bg image 30% + gradient overlay + 2 buttons).
- Footer (see §6.1).

---

## 8. State & Logic

- No global store, no data fetching, no router loaders. All state is local `useState`:
  - `AppShell`: `mobileMenuOpen`, `scrolled`.
  - `Properties`: `availability`, `currentPage`, `filters` (visual only).
  - `PropertyDetails`: `activeTab`, `selectedRoom`, `stayType`, `moveIn`, `mainPhoto`, `lightbox`.
  - `ChefsTable`: `activeDay` (init today), `animate`, `paused` + autoplay timeout.
  - `Login`: `tab`, `fullName/email/mobile`, `error/success`, `googleLoading`.
- Effects: scroll listener, body overflow lock, scroll-to-top, autoplay timer.
- Validation only in Login (mobile 10-digit, signup name/email regex).
- No persistence (no localStorage), no API calls.

---

## 9. Assets & Media

- **Bundled local (`src/img`, imported → Vite hashed):**
  - `Hero section image .png` (home hero)
  - `Houses/House{1,2,3,4,5,6}.png` (cards + galleries; note space in “House 2.png/3.png”)
  - `productive & peace/{dining,bedroom,lock,coworking}.png` (lifestyle mosaic; + 4 unused long-hash PNGs)
  - `Chef served/{dosa,dal,Background}.png` (menu/food; + 2 unused long-hash PNGs + stray PDF `fortress-compass-saas-gtm-brief.pdf`)
- **Public (`public/*.png|svg`, likely Figma export):** `d805a, 3ae89, 0e974, d2ea0…` + icon SVGs — referenced only by dead `img*` constants in `App.tsx`, otherwise unused.
- **CDN:** Unsplash `images.unsplash.com/photo-*` (ChefsTable/CoLiving/About/Login cards), `i.pravatar.cc` avatars. Requires network; no fallback.
- Recommendation: consolidate on `src/img`, delete dead `/assets` constants + unused long-hash files + stray `loginpage.html`/`New Text*.txt`.

---

## 10. Build, Dev & Figma Integration

- **Dev:** Vite server `0.0.0.0:$PORT` (8443), `strictPort`, ignores `.figma/**` in watch. Hot reload via React plugin.
- **`vite.config.ts` plugins:**
  1. `react()` — JSX + Fast Refresh.
  2. `tailwindcss()` — Tailwind v4.
  3. `figmaSiteConfiguration(site.json)` — injects lang/title/meta/OG/GA/robots/custom scripts/bypass links; serves `/robots.txt`.
  4. `figmaErrorOverlayReplay()` — replays last WS error to late-connecting preview sockets.
  5. `figmaReactRefreshBoundaryFallback()` — full-reload when a module loses its Refresh boundary (re-export refactor).
  6. `figmaMakeKitPlugin` — serves `/.figma/make/kit.html` + `virtual:figma-stories` for design-surface grid (dev only).
- **`site.json`:** currently placeholder (“Create and customize stunning frames…”, `robots.index=false`) — should be updated to Dozo Stays title/description.
- **Aliases:** `@` → `./src` (configured but rarely used; most imports are relative).
- **Checks:** no tests, no lint script, no CI config in repo.

---

## 11. Responsive Design

- Breakpoints: `sm` (grids, hero heights), `md` (nav switch, gallery row, footer 2-col), `lg` (2-col heroes, sidebar row, 3-4-col grids, sticky booking card), `xl` (3-col listings).
- Home hero stacks on mobile; image height scales 540→620→680px.
- Properties sidebar stacks above grid on mobile; search pill wraps (`flex-col lg:flex-row` in hero bar, `flex-1 min-w-0` inputs).
- PropertyDetails gallery `flex-col md:flex-row`, booking card full-width → sticky 403px.
- Carousel day pills wrap; meal grid `1 → md:3`.
- Login split `flex-col lg:flex-row`, left panel becomes static top section on mobile.
- All sections use `flex-wrap` CTA rows and `overflow-x-auto` tab bars for narrow screens.

---

## 12. Accessibility & Performance Notes

- Good: semantic sections/nav, `aria-label`s on icon buttons, `role=tablist/tab` + `aria-selected`, `alt` on images, `lazy` loading on below-fold Unsplash images, `prefers-reduced-motion` disables menu progress.
- Gaps: pill tabs use `<button>` without keyboard arrow handling; lightbox missing focus trap / Esc close; color contrast on lime-on-white pills should be audited; footer social buttons lack labels in some pages; Unsplash hotlinks add waterfall + CLS risk (no width/height); duplicate footers inflate bundle.
- `index.css`: global antialiasing, `scroll-behavior: smooth`, `image-rendering: high-quality`.

---

## 13. Known Gaps / Suggested Next Steps

1. **Extract shared components:** `<Footer/>`, `<SectionHeader/>`, `<DarkBand/>`, `<CTAPanel/>`, `<PropertyCard/>`, `<IconTile/>` — remove 6× footer duplication.
2. **Wire real interactions:** search/filter/sort/pagination in Properties; Book/Schedule/Call CTAs; mobile price slider; locality dropdown.
3. **Backend:** properties API, bookings, auth (OTP + Google OAuth), image CDN/CMS to replace hardcoded arrays.
4. **Update `site.json`:** real title/description/OG, `robots.index=true` when ready.
5. **Cleanup:** delete dead `/assets` constants, unused long-hash PNGs, stray PDF/txt/html files; standardize `House 2.png` filename (space).
6. **A11y:** Esc-close + focus trap for lightbox, keyboard carousel, label social buttons, contrast check.
7. **Tests:** add at least route smoke + price/advance math + login validation unit tests (none exist today).

---

## 14. Quick Reference — Where to Edit What

| Want to change… | Edit |
|---|---|
| Navbar / routes | `src/App.tsx:98-264` + `1104-1110` |
| Home hero / sections | `src/App.tsx:270-1102` |
| Property data / prices | `src/data/properties.ts:62-216` |
| Listings UI | `src/Properties.tsx` |
| Details / booking | `src/PropertyDetails.tsx` |
| Weekly menu | `src/ChefsTable.tsx:37-234` |
| Co-living content | `src/CoLiving.tsx:26-142` |
| About content | `src/About.tsx:22-118` |
| Auth UI | `src/Login.tsx` |
| Fonts / global CSS | `src/index.css` |
| Site meta | `.figma/make/site.json` |
| Build / dev server | `vite.config.ts` |

