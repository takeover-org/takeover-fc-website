# Takeover Creatives FC — Build Progress

Last updated: 2026-11-28 | Branch: `main`
**Both halves are live and connected. Enquiry email runs through Resend.**

| | Where | Hosted on |
|---|---|---|
| Website | https://fc.takeovercreatives.com | Vercel (team `takeover6`), auto-deploys from `main` |
| Admin panel + API | https://fc-api.takeovercreatives.com/admin | Hostinger Business, `~/apps/takeover-fc-api` |

---

## Where things stand

The website reads every piece of content from the admin panel's API, and a
save in the panel reaches the live site in about 10 seconds (verified live on
28 Nov by editing a page through the backend and reverting it).

M5 (premium restyle) shipped on 28 Nov after the drawings were approved:
design canvas https://claude.ai/artifact/WajAiyiAk4CihsrfHSN9aL.

Website enquiries are stored in the panel and emailed through Resend to
online@takeovercreatives.com, the club's only inbox for now. Resend reports
the domain verified and the API key works (checked 28 Nov). **Not yet
proven end to end:** the owner's test message from /contact.

---

## Sessions

| # | Date | What was built | Commit |
|---|---|---|---|
| **1** | 17 Aug | The whole public website — 53 routes, design system, content, SEO, accessibility | `46ea202` |
| **2** | 18 Aug | Crest aspect-ratio fix across four components; LAN origins allowed so phone testing works | `c4325aa` |
| **3** | 22 Aug | Monorepo restructure; Laravel 13 + Filament 5 admin panel; roles; smoke tests | `92bdee7` |
| **4** | 22 Aug | Content API, media resolver, ClubSeeder, on-demand revalidation, deployment guide | `af3dbbc` |
| **5** | 28 Nov | First deploy (Hostinger + Vercel). M1 forms with rich editors and uploads + Site settings; M2 custom roles and permissions; M3 editable website pages; M4 site reads the API; one-command backend deploy; M5 restyle, Home screen, activity log; backdoor quarantined on the shared host; staff manual (PDF); enquiries through Resend | `05c0099` → `f09a2e8` |

---

## ✅ Done and verified

### Website (`apps/web`)

- 53 routes, all prerendered. Typecheck and lint clean, zero warnings.
- Every page of the master plan's structure (§9) built, including the full
  14-section homepage wireframe (§60).
- Design system from the crest: emerald `#083018`, gold `#A88838`, cream.
  Both signature components (§59) implemented — the Takeover Line and the
  Takeover Grid.
- SEO (§53): per-page metadata, canonical URLs, OG images, sitemap, robots, and
  JSON-LD for `SportsTeam`, `Person`, `SportsEvent`, `NewsArticle`,
  `BreadcrumbList`.
- Accessibility (§48): skip link, focus rings, labelled forms, real tab
  semantics, alt text, full `prefers-reduced-motion` support.
- Verified visually at desktop and mobile widths. Two real bugs found and fixed
  this way: a date/opponent collision in the next-match panel, and the crest
  aspect ratio.

### Admin panel (`apps/api`)

- Laravel 13.26 + Filament 5.7, branded in club colours, grouped as Football /
  Newsroom / The Club / Media / Administration.
- **The match form is the one that matters** (§51) and is hand-built: entering a
  fixture is four fields; result, timeline, line-up, statistics and report stay
  hidden until a match is marked *Played*. Slugs generate from opponent + date.
- Role-based access (§65) — admin, editor, media, viewer — enforced in code and
  covered by tests. Deactivated accounts keep history but cannot sign in.
- Read-only JSON API at `/api/v1` returning the exact shapes the frontend's
  TypeScript types describe.
- On-demand revalidation: a save pings the site to rebuild only affected pages.
  A failed ping is logged and swallowed so a save never errors.
- `ClubSeeder` loads only content the club can stand behind — both documented
  players, real squads, real articles, real photography.
- **15 tests passing**: panel rendering, role enforcement, API shapes,
  published-only guarantee, played vs scheduled fixtures, revalidation fires
  with the right tag and secret, and a failing revalidation cannot break a save.

---

## ✅ Done on 28 Nov

- **M1 Forms.** All nine content forms are hand-built. Long text is a rich
  editor (stored as HTML in new `*_html` columns, old columns kept), lists are
  repeaters and tag inputs, every image is an upload with a crop tool. Seed
  photography now lives on the backend. Site settings screen added. The
  "saving corrupts the record" blocker is fixed and covered by tests.
- **M2 Access.** Custom roles with View/Add/Edit/Delete per section
  (`App\Support\Access` is the one registry). Administrator is locked and
  always complete; nobody can grant more than they hold; the last active
  administrator cannot be switched off or demoted; users are deactivated,
  never deleted.
- **M3 Pages.** Website pages section edits the words, lists and photos of 12
  pages, shaped by `App\Support\PageContent`; served at `/api/v1/pages`.
- **M4 Website.** `apps/web/src/lib/data.ts` reads everything from the API with
  cache tags; rich text renders through `components/rich-text.tsx`. Without
  `NEXT_PUBLIC_API_URL` the built-in content is used, so local dev works offline.
- **Security.** Dependencies updated (27 advisories cleared, including a
  critical Laravel one). Sanitised HTML is enforced on the API side, proven by
  a planted fault.
- **Tests:** 36 backend tests, each new guard proven red by a planted fault.

- **M5 Look.** Filament Vite theme from the crest; top bar (Home, Football,
  News, Media, More) on laptops, bottom tab bar on phones; split sign-in;
  Home screen driven by real data; append-only `activity_log` feeding
  "Recent changes"; initials avatars drawn locally.
- **Enquiries and email.** Contact forms post to `POST /api/v1/enquiries`
  (CORS: only fc.takeovercreatives.com). Order: validate (consent required,
  honeypot, 5 per 10 min per IP) → store in `enquiries` → email the club
  inbox (reply-to the sender) → thank-you to the sender, via Resend
  (`resend/resend-php`). A mail failure never loses an enquiry; the panel
  shows "Club email sent" or "Not sent". New **More → Enquiries** screen
  (read, reply by email, mark handled; never edited or deleted), a Needs-you
  line on Home, and an `enquiries` permission (Editor: view and edit; Viewer:
  view). Every club address in Site settings is
  online@takeovercreatives.com until the club has the others.
- **Resend.** takeovercreatives.com verified (eu-west-1). DNS at `send` is now
  one CNAME to `send.forge.rmta.net` (replaced the old MX and SPF records);
  `resend._domainkey` and `_dmarc` unchanged. Server `.env`: `MAIL_MAILER=resend`,
  `MAIL_FROM_ADDRESS=online@takeovercreatives.com`, `RESEND_API_KEY` set by
  the owner (never in chat or git).
- **Staff manual.** `~/Desktop/Takeover-FC-Admin-Panel-Guide.pdf`, 10 pages
  with screenshots and the administrator's sign-in details. Written before
  email existed, so it still calls the contact details placeholders and has no
  Enquiries section.
- **Tests:** 49 backend tests.

### Security, 28 Nov
An attacker's web file manager ("XSH Dosya Yöneticisi", `sgz-*.php`, 242 KB)
was planted in 16 site folders on the shared Hostinger account on 16 Apr
2026 at 05:47, plus a command-runner `ex.php` and `wp-abc.zip` on
ahmedhelpnetwork.org. With the owner's yes, all 18 files were moved to
`~/quarantine/2026-11-28/` (chmod 000, `MANIFEST.txt` lists origin and md5)
and the backdoor URL now returns 404; every site that resolves still loads.
The FC backend's app key was rotated. How the attacker got in is unknown.

### Incident, 28 Nov
A hand rsync copied the Mac's `bootstrap/cache/packages.php` (which lists dev
packages) to the server, and the API returned 500 for about 2 minutes until
`composer install` rebuilt it. `scripts/deploy-api.sh` now excludes that cache
and always installs; use only the script.

## ⚠️ Outstanding — needs a decision or information

| # | Item | Who |
|---|---|---|
| 1 | ~~Hostinger PHP version~~ Done: 8.4 for the site. The SSH command line defaults to 8.2, so always call `/opt/alt/php84/usr/bin/php`. | — |
| 2 | **The two UI documents from Moses never arrived.** Searched the project, Downloads, Desktop, Documents and everything modified under `~/dev` — not on the machine. Offered to search Gmail/Drive; not yet actioned. | John |
| 3 | **Real squad, staff and fixtures** to be entered through the panel (blocked by #1 above for players). | Club |
| 4 | **Contact details:** all emails are now online@takeovercreatives.com. The **phone number, address and social links are still placeholders**: edit them in More → Site settings. | Club |
| 5 | ~~`site.url`~~ Done: `https://fc.takeovercreatives.com`. | — |
| 7 | **Change the database password** in hPanel (it was shared in chat), then update `DB_PASSWORD` in the server `.env`. | Owner |
| 8 | **After the backdoor:** run hPanel → Security → Malware Scanner; change the hPanel, FTP/SSH and every WordPress admin password on the account; update plugins and themes on all WordPress sites. Six domains on the account have no DNS (takeovercreativesug.com, justakeover.com, axelusglobal.com, wahtt.institute, humblevesselfoundationandclinic.org, letstalkaboutautism.org points elsewhere). | Owner |
| 9 | **Vercel previews are SSO-protected** under team `takeover6`, so reviewers outside that team cannot open them. | Owner |
| 10 | **Send a test enquiry** from https://fc.takeovercreatives.com/contact, then confirm both emails arrived and the panel shows them as sent. | Owner |
| 11 | **Swap the Resend key** for one with Sending access only, limited to takeovercreatives.com (the current key has full access). Same command as before, then delete the old key in Resend. | Owner |
| 12 | **Reprint the staff manual** with the new address and an Enquiries section before sending it to the club. | — |
| 6 | **Privacy policy and terms** need review against Uganda's Data Protection and Privacy Act. Both pages carry a visible notice until then. | Club |

---

## Deploy

- Backend: `scripts/deploy-api.sh` (tests → DB backup to `~/backups` → upload →
  install → migrate → cache → URL checks). Never rsync by hand.
- Frontend: push to `main`; Vercel builds `apps/web` (Root Directory setting).
- Full runbook: `docs/DEPLOYMENT.md`.

## Next

1. Confirm the first real enquiry end to end (item 10 above).
2. Optional polish: draw-matched role permission table, record-name titles on
   edit pages, and the list-plus-side-panel layout from the Players drawing.
3. Contract migration: drop the legacy paragraph columns and `users.role` now
   that M5 has shipped (they are kept, unread, for rollback).

---

## Running it locally

```bash
# Website
cd apps/web && npm install && npm run dev          # localhost:3000

# Admin panel + API
cd apps/api && composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve                                   # localhost:8000/admin
```

The seeders create no panel user. Create a local one:
`php artisan tinker --execute="App\Models\User::create(['name'=>'Local Admin','email'=>'local@example.test','password'=>'a-long-local-password','is_active'=>true])->assignRole('Administrator');"`

Locally `MAIL_MAILER=log` is fine: enquiries are stored and the emails are
written to `storage/logs` instead of being sent. The panel theme needs
`npm install && npm run build` in `apps/api` once.

```bash
cd apps/api && php artisan test        # 49 tests
cd apps/web && npm run typecheck && npm run lint && npm run build
```
