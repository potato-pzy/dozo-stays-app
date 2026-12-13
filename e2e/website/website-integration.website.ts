import { readdir, stat, unlink } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import type { Browser, BrowserContext, Page } from 'playwright/test';
import { expect, test } from 'playwright/test';

/*
 * End-to-end coverage of every connection between the marketing website and
 * the app: live listings, prices and deep links; property photos (add,
 * reorder, delete) and website section images reaching an already-open
 * website tab; room photos and amenities; publication changes; login and
 * application hand-offs; CORS; and every way the website must degrade
 * gracefully: images that fail to load, photos lost from the app's storage,
 * a slow (waking) app, an unreachable app. Also: hidden tabs stop polling,
 * and every page fits a phone screen.
 *
 * STORAGE=s3 marks a run against object storage (MinIO/S3/R2); the one test
 * that deletes a stored file from the local disk is skipped there.
 */

const APP = (process.env.APP_URL ?? 'http://localhost:8080').replace(/\/$/, '');
const SITE = (process.env.WEBSITE_URL ?? 'http://localhost:8443').replace(
    /\/$/,
    '',
);
const OWNER_EMAIL = process.env.OWNER_EMAIL ?? 'arjun@openkos.com';
const OWNER_PASSWORD = process.env.OWNER_PASSWORD ?? 'password';

const PROPERTY = 'Greenview Residency';
const SLUG = 'ope-184-demo-greenview-residency';

const fixtures = path.join(
    path.dirname(fileURLToPath(import.meta.url)),
    'fixtures',
);
const fixture = (name: string) => path.join(fixtures, name);
const appRoot = path.resolve(
    path.dirname(fileURLToPath(import.meta.url)),
    '../..',
);
const ON_OBJECT_STORAGE = process.env.STORAGE === 's3';
const SCREENSHOTS = process.env.WEBSITE_SCREENSHOTS;

test.describe.configure({ mode: 'serial' });

let visitor: BrowserContext;
let owner: BrowserContext;
let listingUrl: string;

async function login(page: Page): Promise<void> {
    await page.goto(`${APP}/login`);
    await page.locator('#email').fill(OWNER_EMAIL);
    await page.locator('#password').fill(OWNER_PASSWORD);
    await page.getByRole('button', { name: 'Log in' }).click();
    await expect(page).not.toHaveURL(/\/login$/);
}

async function findListingUrl(page: Page): Promise<string> {
    await page.goto(`${APP}/properties`);
    await page.getByText(PROPERTY, { exact: true }).first().click();
    await expect(page).toHaveURL(/\/properties\/[^/]+$/);
    const key = page.url().match(/\/properties\/([^/?#]+)/)?.[1];
    expect(key).toBeTruthy();

    return `${APP}/properties/${key}/listing`;
}

/** The website card for the test property (on the Stays page). */
const card = (page: Page) =>
    page.locator(`[data-testid="listing-card"][data-slug="${SLUG}"]`);
const cardImage = (page: Page) => card(page).getByTestId('listing-image');

async function imageLoaded(page: Page, selector: string): Promise<boolean> {
    return page
        .locator(selector)
        .first()
        .evaluate(
            (img: HTMLImageElement) => img.complete && img.naturalWidth > 0,
        );
}

async function openPhotos(page: Page): Promise<void> {
    await page.goto(listingUrl);
    await page.getByRole('button', { name: 'Manage photos' }).click();
    await expect(
        page.getByRole('heading', { name: 'Manage photos' }),
    ).toBeVisible();
}

async function uploadPhoto(page: Page, file: string): Promise<void> {
    await openPhotos(page);
    await uploadInOpenSheet(page, file);
}

/** Uploads into whichever photo manager sheet is open (property or room). */
async function uploadInOpenSheet(page: Page, file: string): Promise<void> {
    const sheet = page.getByRole('dialog');
    const addButton = sheet.getByRole('button', {
        name: /Add (photos|your first photo)/,
    });

    if (await addButton.count()) {
        await addButton.first().click();
    }

    await sheet
        .getByLabel('Photo', { exact: true })
        .setInputFiles(fixture(file));
    const responsePromise = page.waitForResponse(
        (r) => r.url().includes('/gallery') && r.request().method() === 'POST',
    );
    await sheet.getByRole('button', { name: 'Upload', exact: true }).click();
    expect((await responsePromise).status()).toBeLessThan(400);
}

/** Deletes every photo in the open photo manager sheet. */
async function deleteAllPhotosInOpenSheet(page: Page): Promise<void> {
    const deleteButtons = page
        .getByRole('dialog')
        .getByRole('button', { name: 'Delete photo' });

    while ((await deleteButtons.count()) > 0) {
        const before = await deleteButtons.count();
        page.once('dialog', (d) => d.accept());
        await deleteButtons.first().click();
        const confirm = page
            .getByRole('alertdialog')
            .getByRole('button', { name: /delete|confirm|remove/i });

        if (await confirm.count()) {
            await confirm.first().click();
        }

        await expect(deleteButtons).toHaveCount(before - 1);
    }
}

/** Opens the app's "Manage photos" sheet for one of the property's room types. */
async function openRoomTypePhotos(page: Page, roomType: string): Promise<void> {
    await page.goto(listingUrl.replace(/\/listing$/, '/unit-types'));
    // Rows open the room type's page when clicked.
    await page.getByRole('cell', { name: roomType, exact: true }).click();
    await expect(page).toHaveURL(/\/unit-types\/[^/]+$/);
    await expect(
        page.getByRole('heading', { name: roomType }).first(),
    ).toBeVisible();
    await page.getByRole('button', { name: 'Manage photos' }).click();
    await expect(page.getByRole('dialog')).toBeVisible();
}

/** Newest file the app stored under storage/app/private/media (local disk). */
async function newestStoredMedia(): Promise<string> {
    const dir = path.join(appRoot, 'storage/app/private/media');
    const files = await Promise.all(
        (await readdir(dir)).map(async (name) => ({
            file: path.join(dir, name),
            mtime: (await stat(path.join(dir, name))).mtimeMs,
        })),
    );
    files.sort((a, b) => b.mtime - a.mtime);
    expect(files.length).toBeGreaterThan(0);

    return files[0].file;
}

test.beforeAll(async ({ browser }: { browser: Browser }) => {
    visitor = await browser.newContext({
        viewport: { width: 1366, height: 900 },
    });
    owner = await browser.newContext({
        viewport: { width: 1366, height: 900 },
    });
    const page = await owner.newPage();
    await login(page);
    listingUrl = await findListingUrl(page);
    await page.close();
});

test.afterAll(async () => {
    await visitor?.close();
    await owner?.close();
});

test('website shows the app’s published listings instead of its sample data', async () => {
    const page = await visitor.newPage();
    const consoleErrors: string[] = [];
    page.on(
        'console',
        (m) => m.type() === 'error' && consoleErrors.push(m.text()),
    );

    const feed = await (
        await page.request.get(`${APP}/api/v1/website/listings`)
    ).json();
    const total = feed.data.length;
    expect(total).toBeGreaterThan(0);

    await page.goto(`${SITE}/#/stays`);
    await expect(page.getByTestId('listing-count')).toHaveText(
        `${total} properties`,
    );
    await expect(card(page)).toBeVisible();
    await expect(card(page)).toContainText(PROPERTY);
    await expect(card(page)).toContainText('Koramangala, Bengaluru');
    await expect(page.getByText('The Willow House')).toHaveCount(0);

    // Homepage featured cards are the first published listings.
    await page.goto(`${SITE}/#/`);
    const featured = page.getByTestId('featured-card');
    await expect(featured).toHaveCount(3);
    await expect(featured.first()).toContainText(feed.data[0].name);

    expect(
        consoleErrors.filter((e) => /CORS|blocked|Failed to fetch/i.test(e)),
    ).toEqual([]);
    await page.close();
});

test('details page uses app rooms and monthly prices, and Book Now opens a prefilled application', async () => {
    const page = await visitor.newPage();
    await page.goto(`${SITE}/#/stays/${SLUG}`);

    await expect(page.getByTestId('room-card')).toHaveCount(3);
    await expect(page.getByTestId('room-card').first()).toContainText(
        'Deluxe Single',
    );
    // Deluxe Single has a weekly (3,200) and a monthly (11,500) rate: the site shows monthly.
    await expect(page.getByTestId('room-card').first()).toContainText(
        '₹11,500',
    );
    // The app publishes no advance amount or nearby places, so a live stay
    // shows neither (sample stays keep their illustrative ones).
    await expect(page.getByText(/ADVANCE$/)).toHaveCount(0);
    await expect(page.getByRole('tab', { name: 'Nearby' })).toHaveCount(0);

    const book = page.getByTestId('detail-book');
    await expect(book).toHaveAttribute(
        'href',
        `${APP}/apply?property=${SLUG}&unit_type=deluxe-single`,
    );

    await book.click();
    await expect(page).toHaveURL(
        new RegExp(`^${APP}/apply\\?property=${SLUG}`),
    );
    await expect(page.locator('#property_id')).toContainText(PROPERTY);
    await expect(page.locator('#unit_type_id')).toContainText('Deluxe Single');

    const applicant = `Website Visitor ${Date.now()}`;
    await page.locator('#name').fill(applicant);
    await page.locator('input[type="tel"]').first().fill('9876543210');
    await page.getByRole('checkbox').last().check();
    await page.getByRole('button', { name: 'Submit application' }).click();
    await expect(page).toHaveURL(/\/apply\/[0-9a-f-]{36}\?token=/);
    await expect(page.getByText(/^Application APP-[0-9A-F]{8}$/)).toBeVisible();
    await page.close();

    // The owner sees the application, linked to the property chosen on the website.
    const ownerPage = await owner.newPage();
    await ownerPage.goto(`${APP}/tenants/applications`);
    await expect(ownerPage.getByText(applicant)).toBeVisible();
    await expect(ownerPage.getByText(applicant).locator('..')).toContainText(
        PROPERTY,
    );
    await ownerPage.close();
});

test('Schedule a Visit opens the application with a visit request filled in', async () => {
    const page = await visitor.newPage();
    await page.goto(`${SITE}/#/stays/${SLUG}`);
    await page.getByTestId('detail-visit').click();

    await expect(page).toHaveURL(
        new RegExp(`/apply\\?property=${SLUG}&intent=visit`),
    );
    await expect(page.locator('#notes')).toHaveValue(
        'I would like to schedule a visit before booking.',
    );
    await expect(page.locator('#property_id')).toContainText(PROPERTY);
    await page.close();
});

test('Login on the website hands off to the app’s real sign-in', async () => {
    const page = await visitor.newPage();
    await page.goto(`${SITE}/#/`);
    await expect(page.getByTestId('nav-login')).toHaveAttribute(
        'href',
        `${APP}/login`,
    );
    await expect(page.getByTestId('nav-book')).toHaveAttribute(
        'href',
        `${APP}/apply`,
    );

    await page.goto(`${SITE}/#/login`);
    await page.getByTestId('login-continue').click();
    await expect(page).toHaveURL(`${APP}/login`);
    await page.locator('#email').fill(OWNER_EMAIL);
    await page.locator('#password').fill(OWNER_PASSWORD);
    await page.getByRole('button', { name: 'Log in' }).click();
    await expect(page).toHaveURL(/\/dashboard/);
    await page.close();
});

test('a photo uploaded in the app appears on an already-open website tab', async () => {
    const site = await visitor.newPage();
    await site.goto(`${SITE}/#/stays`);
    await expect(cardImage(site)).toBeVisible();
    await expect(cardImage(site)).not.toHaveAttribute(
        'src',
        /\/listings\/media\//,
    );

    const app = await owner.newPage();
    await uploadPhoto(app, 'property-photo.jpg');

    // No reload: the open tab re-checks the feed and swaps the image in.
    await expect(cardImage(site)).toHaveAttribute(
        'src',
        new RegExp(`^${APP}/listings/media/\\d+\\?v=[0-9a-f]{12}$`),
    );
    await expect
        .poll(() =>
            imageLoaded(
                site,
                `[data-slug="${SLUG}"] [data-testid="listing-image"]`,
            ),
        )
        .toBe(true);

    await site.goto(`${SITE}/#/stays/${SLUG}`);
    await expect(site.getByTestId('detail-main-photo')).toHaveAttribute(
        'src',
        /\/listings\/media\/\d+\?v=/,
    );
    await app.close();
    await site.close();
});

test('changing the cover photo in the app changes the website cover', async () => {
    const site = await visitor.newPage();
    await site.goto(`${SITE}/#/stays`);
    const firstSrc = await cardImage(site).getAttribute('src');
    expect(firstSrc).toMatch(/\/listings\/media\/\d+/);

    const app = await owner.newPage();
    await uploadPhoto(app, 'property-photo-2.jpg');
    // Still the first photo as cover.
    await site.waitForTimeout(5_000);
    await expect(cardImage(site)).toHaveAttribute('src', firstSrc!);

    await openPhotos(app);
    await app
        .getByRole('dialog')
        .getByRole('button', { name: 'Make cover' })
        .last()
        .click();

    await expect(cardImage(site)).not.toHaveAttribute('src', firstSrc!);
    await expect(cardImage(site)).toHaveAttribute(
        'src',
        /\/listings\/media\/\d+\?v=/,
    );
    await app.close();
    await site.close();
});

test('deleting every photo in the app puts the website back on its bundled image', async () => {
    const site = await visitor.newPage();
    await site.goto(`${SITE}/#/stays`);
    await expect(cardImage(site)).toHaveAttribute('src', /\/listings\/media\//);

    const app = await owner.newPage();
    await openPhotos(app);
    await deleteAllPhotosInOpenSheet(app);

    await expect(cardImage(site)).not.toHaveAttribute(
        'src',
        /\/listings\/media\//,
    );
    await expect
        .poll(() =>
            imageLoaded(
                site,
                `[data-slug="${SLUG}"] [data-testid="listing-image"]`,
            ),
        )
        .toBe(true);
    await app.close();
    await site.close();
});

test('website section images follow Public Portal → Website, including restore', async () => {
    const site = await visitor.newPage();
    await site.goto(`${SITE}/#/`);
    const hero = site.getByTestId('hero-image');
    const bundledHero = await hero.getAttribute('src');
    expect(bundledHero).not.toContain('/branding/');

    const app = await owner.newPage();
    await app.goto(`${APP}/public-portal/website`);
    await expect(
        app.getByRole('heading', { name: 'Website images' }),
    ).toBeVisible();
    const heroCard = app.locator('[data-slot-card="hero"]');
    await heroCard
        .locator('input[type="file"]')
        .setInputFiles(fixture('website-hero.jpg'));
    await heroCard.getByRole('button', { name: 'Upload', exact: true }).click();
    await expect(heroCard.locator('img')).toHaveAttribute(
        'src',
        /\/branding\/website-hero\?v=/,
    );

    await expect(hero).toHaveAttribute(
        'src',
        new RegExp(`^${APP}/branding/website-hero\\?v=[0-9a-f]{12}$`),
    );
    await expect
        .poll(() => imageLoaded(site, '[data-testid="hero-image"]'))
        .toBe(true);
    // Other slots keep the website defaults.
    await expect(site.getByTestId('slot-kitchen-banner')).not.toHaveAttribute(
        'src',
        /\/branding\//,
    );

    // Kitchen dish also drives the Chef's Table page.
    const dishCard = app.locator('[data-slot-card="kitchen-dish-primary"]');
    await dishCard
        .locator('input[type="file"]')
        .setInputFiles(fixture('property-photo-2.jpg'));
    await dishCard.getByRole('button', { name: 'Upload', exact: true }).click();
    await expect(dishCard.locator('img')).toBeVisible();
    await site.goto(`${SITE}/#/chefs-table`);
    await expect(
        site
            .locator('img[src*="/branding/website-kitchen-dish-primary?v="]')
            .first(),
    ).toBeAttached();

    // Restore defaults: the website returns to its bundled images.
    await heroCard.getByRole('button', { name: 'Restore default' }).click();
    await expect(
        heroCard.getByText('Using the website’s built-in image'),
    ).toBeVisible();
    await dishCard.getByRole('button', { name: 'Restore default' }).click();
    await expect(
        dishCard.getByText('Using the website’s built-in image'),
    ).toBeVisible();

    await site.goto(`${SITE}/#/`);
    await expect(site.getByTestId('hero-image')).toHaveAttribute(
        'src',
        bundledHero!,
    );
    await app.close();
    await site.close();
});

test('unpublishing in the app removes the stay from the website, publishing brings it back', async () => {
    const site = await visitor.newPage();
    await site.goto(`${SITE}/#/stays`);
    await expect(card(site)).toBeVisible();
    await expect(site.getByTestId('listing-count')).toHaveText(
        /^\d+ properties$/,
    );
    const total = Number(
        (await site.getByTestId('listing-count').textContent())?.match(
            /\d+/,
        )?.[0],
    );

    const app = await owner.newPage();
    const publish = app.getByRole('button', { name: 'Publish', exact: true });
    const unpublish = app.getByRole('button', { name: 'Unpublish' });
    await app.goto(listingUrl);

    try {
        await unpublish.click();
        await expect(publish).toBeVisible();

        await expect(card(site)).toHaveCount(0);
        await expect(site.getByTestId('listing-count')).toHaveText(
            `${total - 1} properties`,
        );

        // A stale link to the unpublished stay goes back to the list.
        await site.goto(`${SITE}/#/stays/${SLUG}`);
        await expect(site).toHaveURL(/#\/stays$/);
    } finally {
        // Always leave the listing published for the next run.
        await app.goto(listingUrl);

        if (await publish.isVisible()) {
            await publish.click();
        }

        await expect(unpublish).toBeVisible();
    }

    await expect(card(site)).toBeVisible();
    await expect(site.getByTestId('listing-count')).toHaveText(
        `${total} properties`,
    );
    await app.close();
    await site.close();
});

test('room photos uploaded in the app show on the website stay page', async () => {
    const site = await visitor.newPage();
    await site.goto(`${SITE}/#/stays/${SLUG}`);
    const mainPhoto = site.getByTestId('detail-main-photo');
    await expect(mainPhoto).toBeVisible();
    await expect(mainPhoto).not.toHaveAttribute('src', /\/listings\/media\//);

    const app = await owner.newPage();
    await openRoomTypePhotos(app, 'Deluxe Single');

    try {
        await uploadInOpenSheet(app, 'property-photo.jpg');

        // The property has no photos of its own, so the room photo leads.
        await expect(mainPhoto).toHaveAttribute(
            'src',
            new RegExp(`^${APP}/listings/media/\\d+\\?v=[0-9a-f]{12}$`),
        );
        await expect
            .poll(() => imageLoaded(site, '[data-testid="detail-main-photo"]'))
            .toBe(true);
    } finally {
        await deleteAllPhotosInOpenSheet(app);
    }

    await expect(mainPhoto).not.toHaveAttribute('src', /\/listings\/media\//);
    await app.close();
    await site.close();
});

test('amenities set in the app show on the website and drive its filters', async () => {
    const site = await visitor.newPage();
    await site.goto(`${SITE}/#/stays`);
    await expect(card(site)).toBeVisible();
    await expect(card(site).locator('[data-amenity]')).toHaveCount(0);

    const app = await owner.newPage();
    const chosen = ['Wi-Fi', 'Security', 'Gym'];
    const setAmenities = async (on: boolean) => {
        await app.goto(listingUrl);
        await app
            .locator('#listing-amenities')
            .getByRole('button', { name: 'Manage' })
            .click();
        const sheet = app.getByRole('dialog');

        for (const name of chosen) {
            const box = sheet.getByRole('checkbox', {
                name: new RegExp(`^${name}\\b`),
            });
            await box.setChecked(on);
        }

        await sheet.getByRole('button', { name: 'Save amenities' }).click();
        await expect(sheet).toBeHidden();
    };

    await setAmenities(true);

    try {
        for (const key of ['wifi', 'cctv', 'gym']) {
            await expect(
                card(site).locator(`[data-amenity="${key}"]`),
            ).toBeVisible();
        }

        await expect(
            card(site).getByRole('img', { name: 'WiFi' }),
        ).toBeVisible();

        // The website's CCTV filter now finds exactly this stay.
        await site.getByRole('checkbox', { name: 'CCTV' }).check();
        await expect(site.getByTestId('listing-count')).toHaveText(
            '1 property',
        );
        await expect(card(site)).toBeVisible();

        await site.goto(`${SITE}/#/stays/${SLUG}`);
        await site.getByRole('tab', { name: 'Amenities' }).click();
        await expect(
            site.locator('[data-testid="detail-amenity"][data-amenity="cctv"]'),
        ).toContainText('CCTV Security');
        await expect(
            site.locator('[data-testid="detail-amenity"][data-amenity="wifi"]'),
        ).toBeVisible();
    } finally {
        await setAmenities(false);
    }

    await site.goto(`${SITE}/#/stays`);
    await expect(card(site)).toBeVisible();
    await expect(card(site).locator('[data-amenity]')).toHaveCount(0);
    await app.close();
    await site.close();
});

test('an app image that fails to load is replaced by the website’s own image', async () => {
    const app = await owner.newPage();
    await uploadPhoto(app, 'property-photo.jpg');

    try {
        const page = await visitor.newPage();
        // The app answers the feed, but cannot serve the photo itself.
        await page.route(`${APP}/listings/media/**`, (route) =>
            route.fulfill({ status: 404, body: '' }),
        );
        await page.goto(`${SITE}/#/stays`);

        await expect(cardImage(page)).toHaveAttribute('data-fallback', '');
        await expect(cardImage(page)).not.toHaveAttribute(
            'src',
            /\/listings\/media\//,
        );
        await expect
            .poll(() =>
                imageLoaded(
                    page,
                    `[data-slug="${SLUG}"] [data-testid="listing-image"]`,
                ),
            )
            .toBe(true);

        await page.goto(`${SITE}/#/stays/${SLUG}`);
        await expect(page.getByTestId('detail-main-photo')).toHaveAttribute(
            'data-fallback',
            '',
        );
        await page.close();
    } finally {
        await openPhotos(app);
        await deleteAllPhotosInOpenSheet(app);
        await app.close();
    }
});

test('photos lost from the app’s storage drop off the website instead of breaking', async () => {
    test.skip(
        ON_OBJECT_STORAGE,
        'Object storage keeps files across restarts; this simulates a lost local disk.',
    );

    const site = await visitor.newPage();
    await site.goto(`${SITE}/#/stays`);
    const app = await owner.newPage();
    await uploadPhoto(app, 'property-photo.jpg');

    try {
        await expect(cardImage(site)).toHaveAttribute(
            'src',
            /\/listings\/media\//,
        );

        // What a host without persistent storage does on restart.
        await unlink(await newestStoredMedia());

        await expect(cardImage(site)).not.toHaveAttribute(
            'src',
            /\/listings\/media\//,
        );
        await expect
            .poll(() =>
                imageLoaded(
                    site,
                    `[data-slug="${SLUG}"] [data-testid="listing-image"]`,
                ),
            )
            .toBe(true);
    } finally {
        await openPhotos(app);
        await deleteAllPhotosInOpenSheet(app);
        await app.close();
        await site.close();
    }
});

test('a slow or sleeping app shows sample stays quickly, then switches to live ones', async ({
    browser,
}) => {
    const context = await browser.newContext();
    const page = await context.newPage();
    let awake = false;

    // Until "awake", the app accepts requests but does not answer (a host
    // waking from sleep), far longer than the site's fetch timeout.
    await page.route(`${APP}/api/v1/website/**`, async (route) => {
        if (awake) {
            await route.continue();

            return;
        }

        await new Promise((resolve) => setTimeout(resolve, 15_000));
        await route.abort('timedout').catch(() => undefined);
    });

    const started = Date.now();
    await page.goto(`${SITE}/#/stays`);
    await expect(page.getByText('(sample listings)')).toBeVisible({
        timeout: 10_000,
    });
    // The build under test gives up after VITE_FETCH_TIMEOUT_MS (3s here,
    // 8s by default), not after the app's minute-long wake-up.
    expect(Date.now() - started).toBeLessThan(8_000);

    awake = true;
    await expect(card(page)).toBeVisible({ timeout: 30_000 });
    await expect(page.getByText('(sample listings)')).toHaveCount(0);
    await context.close();
});

test('a hidden tab stops checking the app, and catches up when shown again', async ({
    browser,
}) => {
    const context = await browser.newContext();
    await context.addInitScript(() => {
        const state = window as unknown as { __hidden?: boolean };
        Object.defineProperty(Document.prototype, 'visibilityState', {
            configurable: true,
            get: () => (state.__hidden ? 'hidden' : 'visible'),
        });
        Object.defineProperty(Document.prototype, 'hidden', {
            configurable: true,
            get: () => Boolean(state.__hidden),
        });
    });
    const page = await context.newPage();
    let feedRequests = 0;
    page.on('request', (request) => {
        if (request.url().startsWith(`${APP}/api/v1/website/listings`)) {
            feedRequests++;
        }
    });

    await page.goto(`${SITE}/#/stays`);
    await expect(card(page)).toBeVisible();
    // An open, visible tab keeps checking (every 4s in the test build).
    const visibleBaseline = feedRequests;
    await expect
        .poll(() => feedRequests, { timeout: 15_000 })
        .toBeGreaterThan(visibleBaseline);

    const setHidden = (hidden: boolean) =>
        page.evaluate((value) => {
            (window as unknown as { __hidden?: boolean }).__hidden = value;
            document.dispatchEvent(new Event('visibilitychange'));
        }, hidden);

    await setHidden(true);
    await page.waitForTimeout(1_000);
    const hiddenBaseline = feedRequests;
    await page.waitForTimeout(10_000);
    expect(feedRequests).toBe(hiddenBaseline);

    await setHidden(false);
    await expect.poll(() => feedRequests).toBeGreaterThan(hiddenBaseline);
    await context.close();
});

test('stays page search, filters, sort and saved stays work', async ({
    browser,
}) => {
    const feed = (
        await (
            await (
                await browser.newContext()
            ).request.get(`${APP}/api/v1/website/listings`)
        ).json()
    ).data as {
        name: string;
        location: { city: string | null };
        inventory?: { available_units: number };
        unit_types?: { inventory: { available_units: number } }[];
    }[];
    const page = await visitor.newPage();
    const count = page.getByTestId('listing-count');
    const plural = (n: number) => `${n} ${n === 1 ? 'property' : 'properties'}`;

    await page.goto(`${SITE}/#/stays`);
    await expect(count).toHaveText(plural(feed.length));

    // Search matches names and localities.
    await page.getByRole('searchbox').fill('Koramangala');
    await expect(count).toHaveText('1 property');
    await expect(card(page)).toBeVisible();
    await page.getByRole('searchbox').fill('');

    // Localities come from the live listings.
    const city = feed[0].location.city!;
    await page.getByLabel('Location').selectOption(city);
    await expect(count).toHaveText(
        plural(feed.filter((l) => l.location.city === city).length),
    );
    await page.getByRole('button', { name: 'Clear All' }).click();
    await expect(count).toHaveText(plural(feed.length));

    // "Available Now" hides fully booked stays.
    const available = feed.filter(
        (l) =>
            (l.inventory?.available_units ??
                (l.unit_types ?? []).reduce(
                    (sum, u) => sum + u.inventory.available_units,
                    0,
                )) > 0,
    ).length;
    await page.getByRole('button', { name: 'Available Now' }).click();
    await expect(count).toHaveText(plural(available));
    await page.getByRole('button', { name: 'Clear All' }).click();

    // The hero type picker and the PG Type checkboxes are one filter.
    await page.getByLabel('PG type').selectOption('ladies');
    await expect(
        page.getByRole('checkbox', { name: 'Ladies PG' }),
    ).toBeChecked();
    await page.getByRole('button', { name: 'Clear All' }).click();

    // Saved stays survive a reload.
    const save = page.getByRole('button', { name: `Save ${PROPERTY}` });
    await save.click();
    await expect(save).toHaveAttribute('aria-pressed', 'true');
    await page.reload();
    await expect(save).toHaveAttribute('aria-pressed', 'true');
    await save.click();
    await expect(save).toHaveAttribute('aria-pressed', 'false');
    await page.close();

    // Price and sort, on the bundled stays (whose prices differ).
    const offline = await browser.newContext();
    const sample = await offline.newPage();
    await sample.route(`${APP}/**`, (route) =>
        route.abort('connectionrefused'),
    );
    await sample.goto(`${SITE}/#/stays`);
    await expect(sample.getByText('(sample listings)')).toBeVisible();
    const prices = async () =>
        (
            await sample
                .getByTestId('listing-card')
                .locator('text=/₹[\\d,]+/')
                .allTextContents()
        ).map((t) => Number(t.replace(/[^\d]/g, '')));

    await sample.getByLabel('Sort by:').selectOption('price-asc');
    const ascending = await prices();
    expect(ascending).toEqual([...ascending].sort((a, b) => a - b));
    await sample.getByLabel('Sort by:').selectOption('price-desc');
    const descending = await prices();
    expect(descending).toEqual([...descending].sort((a, b) => b - a));

    const limit = ascending[Math.floor(ascending.length / 2)];
    await sample
        .getByLabel('Max Rent')
        .fill(String(Math.ceil(limit / 500) * 500));
    await expect
        .poll(async () => Math.max(...(await prices())))
        .toBeLessThanOrEqual(Math.ceil(limit / 500) * 500);
    expect((await prices()).length).toBeLessThan(ascending.length);
    await offline.close();
});

test('every website page fits a phone screen', async ({ browser }) => {
    const context = await browser.newContext({
        viewport: { width: 390, height: 844 },
        isMobile: true,
        hasTouch: true,
        deviceScaleFactor: 2,
    });
    const page = await context.newPage();
    const pages = [
        ['home', '/#/'],
        ['stays', '/#/stays'],
        ['stay', `/#/stays/${SLUG}`],
        ['sample-stay', '/#/stays/1'],
        ['chefs-table', '/#/chefs-table'],
        ['co-living', '/#/co-living'],
        ['about', '/#/about'],
        ['login', '/#/login'],
    ] as const;

    for (const [name, route] of pages) {
        await page.goto(`${SITE}${route}`);
        await page.waitForLoadState('networkidle');
        // Mobile browsers widen the layout to fit oversized content, so
        // compare with the phone's width, not window.innerWidth.
        const width = await page.evaluate(
            () => document.documentElement.scrollWidth,
        );
        expect(
            width,
            `${name} is ${width}px wide on a 390px phone`,
        ).toBeLessThanOrEqual(390);

        if (SCREENSHOTS) {
            await page.screenshot({
                path: path.join(SCREENSHOTS, `mobile-${name}.png`),
                fullPage: true,
            });
        }
    }

    await context.close();

    if (SCREENSHOTS) {
        const desktop = await visitor.newPage();

        for (const [name, route] of pages) {
            await desktop.goto(`${SITE}${route}`);
            await desktop.waitForLoadState('networkidle');
            await desktop.screenshot({
                path: path.join(SCREENSHOTS, `desktop-${name}.png`),
                fullPage: true,
            });
        }

        await desktop.close();
    }
});

test('the feed is readable by the website origin only', async ({ request }) => {
    const allowed = await request.get(`${APP}/api/v1/website/site`, {
        headers: { Origin: SITE },
    });
    expect(allowed.headers()['access-control-allow-origin']).toBe(SITE);

    const other = await request.get(`${APP}/api/v1/website/site`, {
        headers: { Origin: 'https://evil.example' },
    });
    expect(other.headers()['access-control-allow-origin']).not.toBe(
        'https://evil.example',
    );

    // From a page on another origin, the browser refuses the response.
    const page = await visitor.newPage();
    await page.goto('about:blank');
    await page.route('https://evil.example/', (route) =>
        route.fulfill({ body: '<html></html>', contentType: 'text/html' }),
    );
    await page.goto('https://evil.example/');
    const outcome = await page.evaluate(async (url) => {
        try {
            await fetch(url);

            return 'read';
        } catch {
            return 'blocked';
        }
    }, `${APP}/api/v1/website/site`);
    expect(outcome).toBe('blocked');
    await page.close();
});

test('when the app is unreachable the website still renders its bundled stays', async ({
    browser,
}) => {
    const offline = await browser.newContext();
    const page = await offline.newPage();
    await page.route(`${APP}/**`, (route) => route.abort('connectionrefused'));

    await page.goto(`${SITE}/#/stays`);
    await expect(page.getByText('(sample listings)')).toBeVisible();
    await expect(page.getByTestId('listing-count')).toHaveText('9 properties');
    await expect(page.getByText('The Willow House')).toBeVisible();

    await page.goto(`${SITE}/#/`);
    await expect(page.getByTestId('featured-card')).toHaveCount(3);

    await page.goto(`${SITE}/#/stays/1`);
    await expect(page.getByText(/ADVANCE$/)).toBeVisible();
    await expect(page.getByRole('tab', { name: 'Nearby' })).toBeVisible();
    // Links still point at the app so visitors can book once it is back.
    await expect(page.getByTestId('nav-book')).toHaveAttribute(
        'href',
        `${APP}/apply`,
    );
    await offline.close();
});
