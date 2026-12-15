# APD Sites

A WordPress **must-use plugin** that adds tradie mini-websites to the
[aussieplatform.app](https://aussieplatform.app) directory. It reuses the
helpers from the directory's own `zz-apd-core.php` (`apd_trades()`,
`apd_get()`, `apd_layout()`, `apd_nonce()`, `apd_family_ok()`, `apd_tb()`, …)
and hooks the existing biz page through `wp_footer` instead of editing core
files.

The directory exposes a listing as a **database row object** (`apd_get()`
returns `$l->id`, `$l->user_id`, `$l->name`, `$l->trades` as a comma separated
string, `$l->suburb_id`, `$l->phone`, `$l->website`, `$l->email`, `$l->abn`,
`$l->licence`, `$l->descr`, `$l->hours`), and `apd_url($l)` returns the relative
`/biz/<id>-<slug>/` path. The plugin follows those conventions exactly.

- Target: **PHP 8.3**, **WordPress 6.x / 7.x**.
- No Composer runtime dependencies, no JavaScript framework.
- Every switch ships **off**.

## Install

1. Copy the loader and its folder into the MU-plugins directory:

   ```
   wp-content/mu-plugins/zz-apd-sites.php
   wp-content/mu-plugins/apd-sites/
   ```

2. `zz-apd-sites.php` loads **after** `zz-apd-core.php` (MU-plugins load in
   alphabetical order). If the core helper `apd_get()` is missing the loader
   bails out quietly and loads nothing.

3. The plugin creates the `apd_tb('sites')` table on `init` via `dbDelta`,
   tracked by the `apd_sites_db_version` option.

## Constants

Set these at the top of `zz-apd-sites.php` (the first three default to `false`):

| Constant | Default | Effect |
| --- | --- | --- |
| `APD_SITES_ON` | `false` | `false` hides every entry point and returns 404 for the routes. Admins can still use the routes for testing. |
| `APD_SITES_BILLING` | `false` | `false` shows no price, no payment step and no payment keys. Publishing just starts the free trial. |
| `APD_SITES_INDEXING` | `false` | `false` marks every `/site/` page `noindex,follow` (meta tag plus `X-Robots-Tag`) and keeps it out of sitemaps. `robots.txt` is never touched. |
| `APD_SITES_AI` | `false` | `true` enables the optional OpenRouter writer. It stays off unless a readable key file exists. |
| `APD_SITES_AI_KEY_FILE` | *(empty)* | Absolute path to a file holding the OpenRouter API key. The key is read on demand and never logged or stored. |
| `APD_SITES_AI_MODEL` | `openai/gpt-4o-mini` | OpenRouter model id used for the one-off copy call. |
| `APD_SITES_EMAILS` | `false` | `true` sends the trial emails (welcome, reminders, the one-off offer). With it `false` nothing is sent and nothing is logged as sent. |
| `APD_QUOTETOOL_ON` | `false` | `true` switches the tradie quote tool on (shortcode, block, REST routes, custom tables, settings). With it `false` the module registers nothing at all. |

The daily AI cap is a WP option, `apd_sites_ai_daily_cap` (default `50`).

### Brand and plan settings

These let the same plugin run a second brand (for example atradesites.com).
Every default reproduces the current aussieplatform.app output byte for byte, so
nothing changes until a constant is set.

| Constant | Default | Effect |
| --- | --- | --- |
| `APD_SITES_BRAND` | `aussieplatform` | Short brand name used in the email signature and as the `From` name. |
| `APD_SITES_DOMAIN` | `aussieplatform.app` | Public domain shown in the footer ("Website by …") and in the emails. |
| `APD_SITES_CURRENCY` | `A$` | Currency symbol used in the plan text and the emails. |
| `APD_SITES_PRICE_MONTH` | `9` | Monthly price. |
| `APD_SITES_PRICE_YEAR` | `49` | Yearly price. |
| `APD_SITES_FROM_EMAIL` | *(empty)* | `From` address for the trial emails. Empty lets WordPress decide. |

They are read through `src/brand.php` (`apd_sites_brand()`, `apd_sites_domain()`,
`apd_sites_currency()`, `apd_sites_price_month()`, `apd_sites_price_year()`,
`apd_sites_from_email()`, `apd_sites_footer_text()`), so no brand or price is
hard-coded.

## Builder flow — `/my-site/<listing_id>/`

**Owner only.** A site can only be built by the listing owner
(`listing.user_id == apd_me()`) or an admin; anyone else is redirected to
`/claim/<id>/`. The builder is a 7-step wizard, one screen at a time, with big
buttons, and every step saves as a **draft** so the owner can come back and edit
until they press **Publish**.

1. **Pick a design** — templates for the listing's trade family are listed
   first, then every other template, each with a live thumbnail.
2. **Your details** — prefilled from the real listing (name, phone, email,
   suburb, ABN, licence, logo, description, trades) and editable. ABN is
   validated against the ATO weights check (`apd_site_abn_valid()`) and the
   phone against `apd_site_phone_valid()`.
3. **Your services** — a tick list built from `apd_site_service_options()` for
   the trades, plus free-text rows for the owner's own services.
4. **Words** — one button, **"Write it for me"** (see *Writing copy* below).
5. **Photos** — upload up to 8 (resized to max 1600px, converted to WebP, EXIF
   stripped), or keep the template's stock images.
6. **Preview** — full live preview at desktop and phone widths.
7. **Publish** — shows the plan **"Free 14-day trial, then A$9/month or
   A$49/year (GST included)"**. While `APD_SITES_BILLING` is `false` publishing
   simply sets `status = pending`, stores `trial_start`, and adds the site to
   the existing admin review queue (`apd_tb('reports')`, reason **Site
   review**). No card, no payment code. A `apd_sites_billing_required` filter is
   left in place so a Stripe step can be slotted in later without touching the
   flow.

Published pages live at **`https://aussieplatform.app/site/<slug>/`** and only
render when `APD_SITES_ON` is `true` **and** an admin has approved the site.
They carry a **"Website by aussieplatform.app"** footer link. When the owner
presses **Publish** the welcome email goes out (if `APD_SITES_EMAILS` is on).

## Plan states

`apd_site_plan_state(array $site, int $now)` (`src/trial.php`, pure PHP) returns
one of:

| State | When |
| --- | --- |
| `draft` | Not published yet. |
| `in_review` | Published, waiting in the admin review queue. |
| `trial` | Live and inside the 14-day trial (also a live site that never recorded a trial, so nothing is dropped by accident). |
| `paid` | Live with the admin-set `paid` flag. |
| `free_basic` | Trial over, no paid flag, and `APD_SITES_BILLING` is `true`. |
| `trial_ended_live` | Trial over, no paid flag, and `APD_SITES_BILLING` is `false` — the current behaviour: the site **stays fully live** with the renewal banner. |
| `rejected` | Rejected by an admin. |

A site and its content are **never deleted** on any state change.

### After the trial: the free basic page

With `APD_SITES_BILLING` on, an ended trial drops `/site/<slug>/` to a reduced
version of the same site: the business name, phone, suburb, up to 3 services,
the about text, one photo, a visible **"Website by aussieplatform.app"** link and
(owner only) an **Upgrade** link. There is no custom domain, no quote form and
no gallery — but the **full content stays stored** and comes back the moment the
site is paid for or put back on a trial. The page keeps the `noindex` rule while
`APD_SITES_INDEXING` is `false`.

## Trial emails

Four plain-text + simple-HTML emails, friendly Australian wording, family-safe,
signed with the brand name. They send with the directory's own `wp_mail()` — no
new mail library — and only ever go to a person who **built the site
themselves** (the listing owner who pressed Publish). Admin test sites
(`is_test`) and sites without an owner address are never emailed.

1. **Welcome** — as soon as the owner presses Publish: the site address and how
   long the trial lasts.
2. **Trial ends in 3 days** — the end date, the site address and an Upgrade link.
3. **Last trial day** — the same idea.
4. **Offer still here** — once, about 30 days after the site dropped to the free
   basic page (billing on only).

Every email carries a short footer saying why it was sent and a one-click
opt-out link (a signed, login-free token) that sets a per-site flag and stops
the reminders. A per-site log (`emails` column, JSON) records which email was
sent and when, so **no email is ever sent twice** even if the job runs twice.

- A daily WordPress cron event, `apd_sites_daily`, finds the due emails (at most
  **50 per run**).
- A CLI command does the same by hand:

  ```
  php bin/send-trial-emails.php --dry-run
  php bin/send-trial-emails.php
  ```

  `--dry-run` prints who would get which email (**site id and email type only**,
  never an address) and sends nothing. Both paths point at the WordPress install
  by walking up for `wp-load.php` (override with `APD_SITES_WP_LOAD`).
- With `APD_SITES_EMAILS` `false` nothing is sent and nothing is logged as sent.

## Writing copy

Step 4 always works without any API key:

- **Default (no AI).** `apd_site_write_copy()` builds friendly Australian
  wording from per-trade-family phrase banks in `src/writer.php` (one bank for
  each of build, outdoor, home, auto, repair, pets, pro). Sentences are seeded
  by the business name and vary, so two sites never read the same.
- **Optional AI.** `apd_sites_ai_write()` is used only when `APD_SITES_AI` is
  `true` **and** `APD_SITES_AI_KEY_FILE` points at a readable file on the
  server. It makes one OpenRouter `chat/completions` request per site with a
  short prompt (`APD_SITES_AI_MODEL`, default `openai/gpt-4o-mini`), capped at
  **600 output tokens** and a **20 second timeout**. A daily cap
  (`apd_sites_ai_daily_cap`, default 50) is tracked in a WP option and logged
  per day in the admin screen. Only the business name, trade, suburb and
  services are sent — **never** emails or phone numbers. The key is never
  hard-coded and never logged.
- **Fallback.** On *any* error (missing key, cap reached, timeout, bad
  response) the code silently falls back to the no-AI writer.

Both paths obey the same rules: honest wording, no invented claims or numbers,
no prices unless the owner typed them, no fake reviews, family-safe language.

## Templates

One folder per template: `templates/<id>/` holding `template.html`, `style.css`,
a `thumbnail` image and `meta.json`.

```json
{
  "id": "cleaning-a",
  "name": "Fresh Home Cleaning",
  "example": false,
  "family": "cleaning",
  "trades": ["cleaner", "carpet-cleaning", "window-cleaning"],
  "thumbnail": "thumb.jpg"
}
```

- `trades` uses the real slugs from `apd_trades()`, or `"*"` for any trade.
- Placeholders are `{{field}}`, `{{#each services}}…{{/each}}`,
  `{{#if key}}…{{/if}}`; all values are escaped when rendered.
- `{{testimonials}}` stays hidden until the owner adds **real** reviews — the
  template never ships fake ones.

Three neutral **"Example layout"** templates ship for any trade
(`example: true`, `trades: ["*"]`): `example-classic`, `example-services`,
`example-gallery`. Four real designs imported from our own ClickSites exports
ship with `example: false`:

| Template | Family | Trades |
| --- | --- | --- |
| `cleaning-a`, `cleaning-b` | cleaning | cleaner, carpet-cleaning, window-cleaning |
| `electrical-a` | electrical | electrician, air-conditioning, solar |
| `plumbing-a` | plumbing | plumber, gasfitter |

Trade families live in `src/trade-families.php`. Every slug from
`apd_trades()` belongs to exactly one family: **build, outdoor, home, auto,
repair, pets, pro**. Design families (`apd_site_design_families()`) are
narrower and are what the importer's `--family=` maps to.

## Adding a new ClickSites design

Two steps, both repeatable. Raw exports are **not** committed (see
`.gitignore`); re-fetch them on demand.

1. **Download** the public ClickSites page and localise its images:

   ```
   php bin/fetch-clicksites.php https://aussieplatform.clicksitepages.com/<slug> import/<folder>
   ```

   This saves `import/<folder>/index.html` (rewriting every
   `media.clicksites.ai` image and same-origin `/assets` image to a local
   `assets/` path) so the import below runs fully offline. Google Fonts links
   are kept; nothing else external is.

2. **Import** the folder into a template:

   ```
   php bin/import-clicksites.php import/<folder> <template-id> --family=cleaning
   php bin/import-clicksites.php import/<folder> <template-id> --trades=plumber,gasfitter
   ```

   The importer detects the Next.js export format automatically: it uses the
   rendered HTML when present and otherwise rebuilds the sections from
   `__NEXT_DATA__`. It then:

   - strips `<script>`, `on*` attributes, `javascript:` URLs, iframes, external
     `<link>`/`@import` tags, analytics and tracking pixels, ClickSites
     branding, and any form posting off-site (the four real templates are
     regression-tested for this);
   - removes made-up stats, awards, "years in business", fake reviews and fake
     licence numbers;
   - replaces the sample text with the canonical placeholders
     (`{{business_name}} {{phone}} {{email}} {{suburb}} {{state}}
     {{service_area}} {{abn}} {{licence}} {{logo}} {{hero_heading}}
     {{hero_sub}} {{about}} {{services[]}} {{why_us[]}} {{testimonials[]}}
     {{cta_text}} {{hours}} {{gallery[]}}`);
   - compresses the images to WebP, writes a `thumbnail`, and writes
     `meta.json` with `example: false`;
   - prints what it removed and any placeholders left for a human to map.

Templates are mobile-first and lazy-load their images.

## Admin

**WP admin → Tradie sites** lists every site with its **plan state** (draft, in
review, trial, free basic, paid, rejected, expired-but-live) and **trial days
left**, an **approve** / **reject with a reason** action, a **Preview** link and
a **Mark as paid** button (sets the `paid` flag and logs who and when). Each row
also shows the **date and type of every trial email sent** and an **opt-out
marker**. A **state filter** narrows the list. A note at the top says whether the
trial emails are on (`APD_SITES_EMAILS`). The same screen shows the AI usage log
(calls per day) and the current daily cap.

## AI search (sitemap and IndexNow)

Everything that helps ChatGPT, Perplexity, Claude and the other AI search
tools find, read and recommend these pages lives in the **shared plugin code**,
so every site running the plugin gets it. It is served by the plugin itself, on
`template_redirect` at priority 3, so it wins over any older sitemap handler.

**Sitemap.** The plugin serves `/sitemap.xml` (a sitemap index) and its child
files `/sitemap-<n>.xml`:

- **A real per-page `<lastmod>`.** Each `<loc>` carries the date that page last
  changed — the database `updated` column — never one shared date for every
  page. A page with no usable date has **no** `<lastmod>` at all (it is never
  stamped with today's date). Trade, trade+state, trade+suburb and area pages
  are dated from the newest change among the listings they actually show.
- **A sitemap index, at most 50,000 URLs per file.** The URL list is split into
  files of at most 50,000 (the sitemaps.org limit) and `/sitemap.xml` lists
  them, each with its own latest date.
- **Only indexable pages are listed.** Listing pages need a contact **and** an
  address; mini-websites need indexing switched on, a `live` status, a slug and
  a business name. `noindex` and thin pages are kept out.
- **Fast.** The URL list costs **two** queries and is cached in a transient
  (6 hours); the XML is cached on disk (6 hours). Ordinary page requests pay
  nothing for it. Creating or changing a page drops the cached list so the next
  sitemap request rebuilds it.

**IndexNow.** When a page is created, or its content or state changes, the
plugin queues its URL and sends it to IndexNow (`api.indexnow.org`) so Bing,
Yandex and the AI crawlers that read the same feed pick the change up quickly:

- The key is read from the **`INDEXNOW_KEY` environment variable** only (never
  from the repo). The key file is served by the server; the plugin never creates
  it. No key means nothing is ever sent.
- URLs are **batched, at most 100 per call and at most one call a minute**, and
  posted **non-blocking on `shutdown`**, so a visitor is never made to wait.
- Failures are **ignored (logged only)**; `noindex` and thin pages are never
  pinged.

Nothing here changes AdSense, `robots.txt` or any existing `noindex` choice.

## Privacy and advertising

The policy text lives in the **shared plugin code** (`src/privacy.php`), so every
site running the plugin serves the same page. It is served by the plugin at
`/privacy/`, on `template_redirect` at priority 2, so it wins over the directory
core's older `/privacy/` page. The page is **server-rendered** (readable without
JavaScript) and indexable.

It keeps every true statement from the existing policy (accounts, hashed
passwords, Google sign-in, listings, reports, cookie-free analytics and the
Australian Privacy Principles) and adds a clearly headed **"Advertising and
cookies"** section explaining that:

- the site shows advertising served by Google AdSense (and clearly labelled
  Amazon affiliate links);
- third-party vendors, including Google, use cookies to serve ads based on a
  person's prior visits to this or other sites;
- Google's advertising cookies let it and its partners serve ads based on those
  visits, with links to opt out at Google Ads Settings and aboutads.info, and to
  "How Google uses information from sites or apps that use our services";
- people can block or delete cookies in their browser, and some features may
  then work less well.

There are also short sections listing **cookies and similar technologies**, a
note for **visitors in the EEA, the UK and Switzerland**, a **contact** line and
a **last updated** date. Nothing here changes AdSense, ad slots, `ads.txt`,
analytics or any cookie the site sets.

## Tradie quote tool

An **optional module** of the same plugin, **off by default**
(`APD_QUOTETOOL_ON`). It lets an Australian tradie build a written quote from a
job template and share it as a link. Nothing is registered — no hooks, no
tables, no screens — while the switch is off. It is switched on as one line in
`zz-apd-sites.php`; the rest of the site's look and rules are untouched.

- **Screens.** A `[tradie_quote_tool trade="plumber"]` shortcode and a
  `tradie-quotetool/quote-tool` block render the same light estimate embed
  (one main **Get estimate** button, no heavy libraries). The estimate tool is
  also added **once** to a tradie's own listing page (`/biz/<id>-<slug>/`, when
  the listing's owner has a saved profile). A **Settings → Quote tool** screen
  holds the fallback hourly rate, call-out fee, materials markup, GST percent,
  terms note, rate limit and the rude-word filter.
- **Bundles.** `front.js`, `front.css`, `block.js` and `admin.css` are published
  to **`wp-content/apd-sites-assets/quotetool/`** (mu-plugins is not
  web-readable on this server).
- **Tradie links.** A unique `page_slug` is built from the business name when a
  profile is first saved, so `/public/job-request/<slug>` and
  `/public/tradie/<slug>` always resolve.
- **Public quote page** at **`/q/<code>/`**. It is **server-rendered** (readable
  without JavaScript) and always **`noindex`** (`meta` plus `X-Robots-Tag`). It
  shows only what the tradie chose to share — no private notes, no customer
  contact details — with **Accept** / **Not this time** buttons. A response is
  **final**: the first answer is kept.
- **Money.** Australian dollars (`A$`). **GST is plain information**, added only
  when the tradie marks the business as registered (default 10%). Every quote
  carries the line *"Estimate only. Final price may change after inspection."*
- **REST routes** live under the **`tqt/v1`** namespace. Public routes are open
  (with a honeypot and a gentle per-IP daily rate limit), tradie routes need a
  signed-in WordPress user, and every `/admin/…` route needs `manage_options`.
  **There is no separate sign-in** — a tradie is just a WordPress user. The
  no-storage calculator has its own higher cap (120 a day per IP) than the five
  a day for form submissions.
- **Tables** are created with `dbDelta` (six `tqt_*` tables), tracked by the
  `apd_tqt_db_version` option.
- **No payments.** Nothing here touches Stripe or any payment code.
- Admin screens stay **`noindex`**.

## Safety

- Every text field runs through `apd_family_ok()`; a failure holds the page for
  review.
- No fake reviews, testimonials or star ratings. No fake prices, stats, awards
  or licence numbers.
- The importer strips scripts, trackers and off-site forms; the owner-only
  builder is enforced server-side (`apd_site_can_manage()`).
- No AdSense or ad slots are added; the site's existing single Auto ads loader
  stays as it is.
- Nonces on every POST, plus rate limits on submit and upload.
- No secrets in git; the AI key lives only in a server-side file.

## Tests

A tiny runner (no Composer, WordPress stubs for the pure `src/` code):

```
cd apd-sites
php tests/run.php
```

It covers the importer (including a Next.js `__NEXT_DATA__` export and the four
real templates), the trade family mapping, the gallery ordering, the renderer
with missing fields, the validator, indexing and route gating, owner-only
access, the no-AI writer for every family, the AI fallback, trial start on
publish, **every plan state**, the **free basic page** (keeps the content, hides
the paid parts, owner-only Upgrade link), the **brand-setting defaults** (output
stays byte-identical), the **trial email decisions** (never twice, opt-out,
test and owner-less sites skipped, switch off sends nothing) and the **dry-run
plan** (carries no address), the **sitemap `<lastmod>`** (real dates, no shared
today, an index over 50,000 URLs, per-url dates in the XML) and the **IndexNow
helpers** (absolute and unique URLs, at most 100 per call, noindex pages never
pinged, the documented endpoint), the **privacy policy** (an "Advertising and
cookies" section with the AdSense, opt-out, EEA/UK/Switzerland, cookie and
contact wording, and no invented claims or counts), the **tradie quote tool**
(23 templates with every trade covered, the money maths to the cent — markup,
call-out fee, minimum charge, discounts, GST on and off — the input helpers, the
rate limit, honeypot and rude-word filter, the six tables and the `tqt/v1` route
permissions, the `/q/<code>/` page, the shortcode and block output, the public
bundle URL and its public-folder sync, the slug built from the business name,
the calculator's own daily cap, the final quote response, and the listing-page
path), and runs `php -l` on every file.

## Layout

```
zz-apd-sites.php            loader (constants + includes)
apd-sites/
  src/                      pure PHP: renderer, sanitiser, validator, trade
                            mapper, router gate, importer, clicksites parser,
                            writer (no-AI + AI), trial helpers, brand settings,
                            trial email decisions and wording, sitemap and
                            IndexNow helpers, privacy-policy text, quote-tool
                            job templates/pricing and validation
  wp/                       routes, DB table, uploads, admin screen, biz link,
                            trial email sending (wp_mail + cron), shared
                            sitemap (index + per-page lastmod), IndexNow, the
                            shared /privacy/ page, and the quote tool (REST
                            routes, tables, settings screen, /q/<code>/ page,
                            listing-page embed)
  assets/quotetool/         front.js, front.css, admin.css, block.js
  templates/                <id>/{template.html, style.css, meta.json, thumb}
  bin/                      fetch-clicksites.php, import-clicksites.php,
                            send-trial-emails.php
  tests/                    run.php + fixtures
reference/                  read-only copies of the directory's own mu-plugins
import/                     raw ClickSites exports (gitignored)
```
