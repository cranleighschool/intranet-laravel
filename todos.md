# Cranleigh Intranet (Laravel) — To-Do

What's left to take this from "Stage 1 built locally" to live, then on to Stages 2 and 3.
Tick things off as you go. Items marked **Decision** need you (or someone else) to choose before the code can be finished.

---

## 1. Google SSO (Google Cloud Console)

Sign-in is already built (`app/Http/Controllers/Auth/GoogleController.php`). It needs an OAuth client from Google, and the keys in `.env`.

### 1a. Create (or choose) a Cloud project

- [ ] Go to <https://console.cloud.google.com> and sign in with a **cranleigh.org** account that can create projects in the organisation.
- [ ] Project picker (top left) → **New project**.
  - Name: `Cranleigh Intranet`
  - Organisation: `cranleigh.org` (important: the app has to belong to the organisation to be "Internal", see 1b)
  - Location: the organisation, or the folder your other school apps live in
- [ ] Alternatively, reuse the Cloud project the Diploma app uses and just add a new client in step 1d. A separate project keeps things tidier.
- [ ] No APIs need enabling: sign-in only uses the `openid`, `email` and `profile` scopes.

### 1b. Branding and audience (the "consent screen")

Google now calls this the **Google Auth Platform** (left menu: Branding, Audience, Clients, Data Access). Older guides call it the "OAuth consent screen".

- [ ] **Google Auth Platform → Get started** (or **Branding**):
  - App name: `Cranleigh Intranet`
  - User support email: an IT group address rather than a person
  - Logo: optional. Skip it unless you want it, because a logo can trigger Google's review on some setups.
  - App home page: `https://intranet.cranleigh.org`
  - Authorised domains: `cranleigh.org`
  - Developer contact email: the IT group address again
- [ ] **Audience → User type: Internal**
  - Only accounts in the cranleigh.org Workspace can sign in, staff and pupils alike.
  - Internal apps need no Google verification and no test-user list.
  - The app also checks the domain itself, so a personal Gmail account is refused even if this is set wrong.
- [ ] **Data Access → Add or remove scopes:** tick `openid`, `.../auth/userinfo.email` and `.../auth/userinfo.profile`. They're all "non-sensitive", so no review is needed.

### 1c. Decide the URLs

Google only accepts redirect URIs that use **HTTPS on a real public domain**. The one exception is `http://localhost`. That means `intranet-laravel.test` **cannot** be used as a redirect URI, even with `herd secure`, because `.test` isn't a public domain.

| Where | Redirect URI |
|---|---|
| Production | `https://intranet.cranleigh.org/auth/google/callback` |
| Staging (see section 4) | `https://intranet-new.cranleigh.org/auth/google/callback` (or whichever name you pick) |
| Local, if you really need Google locally | `http://localhost:8000/auth/google/callback` (run `php artisan serve` and set `APP_URL=http://localhost:8000`) |

Locally you usually won't need Google at all: when `APP_ENV=local`, the login page has a "sign in as" box.

### 1d. Create the OAuth client

- [ ] **Google Auth Platform → Clients → Create client**
  - Application type: **Web application**
  - Name: `Intranet – production` (make a second one called `Intranet – staging/local` with the other URIs, so you can delete either without breaking the other)
  - Authorised JavaScript origins: leave empty. Sign-in happens on the server, so none are needed.
  - Authorised redirect URIs: the URI(s) from 1c
- [ ] Click **Create**, then **download the JSON** or copy the **Client ID** and **Client secret** straight away. The new console only shows the secret in full once.
- [ ] Store the secret somewhere safe, such as the IT password vault. Never commit it to git.

### 1e. Put the keys in `.env`

```dotenv
GOOGLE_CLIENT_ID=xxxxxxxx.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=GOCSPX-xxxxxxxx
INTRANET_GOOGLE_DOMAIN=cranleigh.org
```

The callback address is always `APP_URL` + `/auth/google/callback`, so `APP_URL` must be exactly the address registered in 1c (e.g. `https://intranet.cranleigh.org`).

- [ ] On the server, run `php artisan config:cache` after editing `.env`.

### 1f. Test it

- [ ] Visit `/login` → **Sign in with Google** → choose a cranleigh.org account. It should return you to the home page, signed in.
- [ ] Check the `users` table has your row with a `google_id`, and the `staff` role.
- [ ] Give yourself super admin: `php artisan intranet:grant-super-admin you@cranleigh.org`
- [ ] Visit `/admin`.
- [ ] Try a personal Gmail account. It should be refused with "Please sign in with your Cranleigh Google account."
- [ ] Troubleshooting:
  - `redirect_uri_mismatch`: the URI in Google must be exactly `APP_URL` + `/auth/google/callback`, including `https` and no trailing slash.
  - `admin_policy_enforced` / "access blocked": in the **Workspace Admin console → Security → API controls → App access control**, mark the new client as **Trusted**. This only happens if the school blocks unconfigured third-party apps.
  - Behind a proxy or load balancer and the callback goes to `http://`: set the trusted proxies in `bootstrap/app.php` (`$middleware->trustProxies(at: '*')`).

---

## 2. Decisions

- [x] **Decision — pupil accounts:** anyone whose email address has a number in it is made a *Pupil* on first sign-in; everyone else is *Staff*. The few staff with a number in their address are changed to Staff by hand under **Admin → Users & roles** after they first sign in.
- [ ] **Decision — first admins:** who is Super Admin, who is Prep admin, who is Senior admin? Add them under **Admin → Users & roles → Add someone before they sign in**. They're matched by email when they first sign in.
- [ ] **Decision — the rest of the WordPress site.** The old intranet has more than the four tile pages, and these URLs will break when the domain moves:
  - Policies (`cranleigh-policies` plugin, `/policies/...`, policy types)
  - Staff Information Hub (`/senior/staff/staff-information-hub/`)
  - Safeguarding video(s) (`/safeguarding-video/` and `/safeguarding-videos/`, two different URLs)
  - ~~e-safety resources (`/e-safety-resources/`)~~ Now a sub-page here, at the same address, with its 6 links.
  - IT forms (IT access form etc.), the eco pledge, calendar and iSAMS events pages
  - Options: move them here as simple pages, keep WordPress at e.g. `old-intranet.cranleigh.org` and redirect, or retire them. Tiles currently point at the old absolute URLs.
  - Any of these that are just a page of links can become a **sub-page** (Admin → Sub-pages), at the same address as before.
- [ ] **Decision — analytics:** the WordPress footer has a Universal Analytics tag (`UA-85165975-1`), which Google switched off in 2023. Drop it (the app has its own click stats now), or add GA4?
- [ ] **Decision — click data retention:** clicks by signed-in users store the `user_id`, which is personal data.
  - Decide how long to keep it (e.g. anonymise after a year).
  - Mention it in the relevant privacy notice or DPIA.
  - Ask me to add a scheduled clean-up once decided.

---

## 3. Content tidy-up (in the admin, after go-live data is in)

- [x] Copy the icons and photos off WordPress (done 2026-12-15 with `php artisan intranet:import-wordpress-images`). They're in:
  - `storage/app/public/icons/wordpress/`: 57 link icons. Git ignores this folder, so copy it to the server by hand.
  - `public/images/audiences/`: the 4 home page photos. Commit these.
  - `public/images/CEOP.gif`: the footer badge. Commit this too.
- [ ] Check the merged links look right. Where the same link was on several pages with different icons, the first page's icon won. For example, Google Mail now uses the Senior Staff icon on all four pages.
- [ ] **iSAMS tile:** its URL contains an old SSO `state` and `nonce` copied from WordPress. Check it still works, or replace it with plain `https://isams.cranleigh.org`.
- [ ] **"SMT Help Email (test)":** still marked "(test)". Rename it or hide it.
- [ ] Look for tiles whose titles are too long for the tile (they don't wrap).
- [ ] Choose background colours. They're all Cranleigh Blue at the moment, as on the old site.
- [ ] **e-safety resources sub-page:** check its 6 links. Several are old `http://` addresses, and "VLE e-safety information" points at the old Blackboard VLE, so it is probably dead. Replace or hide it.
- [ ] **Recruitment hub:** create it under **Admin → Sub-pages → New sub-page**, add its links from the sub-page's **Tiles → Add a link**, then add a tile that opens it (a new link, "Clicking the tile opens: A sub-page") to the main page(s) it belongs on.

---

## 4. Getting it live

### Code and hosting
- [x] `git init`, create `cranleighschool/intranet-laravel` on GitHub, and push. Check that `.env` isn't committed.
- [ ] House style: commit the built CSS and JS so the server needs no Node. Remove `/public/build` from `.gitignore`, then run `npm run build` before each commit that changes the front end.
- [ ] Write a deploy script for `csweb03` that runs the "Updating" steps in the README (`git pull`, `composer install`, `npm ci && npm run build`, `migrate --force`, `optimize`).
  - Decide how it's triggered: GitHub's own runners can't reach `csweb03`, so either a self-hosted runner on the server or a script on the server that checks for new releases.
  - Have it record a GitHub deployment to the `production` environment, so the README's deployment badge shows its status. Until then the badge says "no status".
- [ ] `csweb03` (RHEL): install PHP 8.5 and PHP-FPM, Composer and Node, then set up the site as in the README's "First deploy", using a staging name first (e.g. `intranet-new.cranleigh.org`) and the `*.cranleigh.org` wildcard certificate.
- [ ] Database: create a MariaDB database and user (SQLite is only for local), and set the `DB_*` values in `.env`.

### First deploy
- [ ] Copy `.env.example` to `.env` and set:
  - `APP_ENV=production`, `APP_DEBUG=false`
  - `APP_URL`
  - the database details
  - the Google keys (section 1)
- [ ] `php artisan key:generate`
- [ ] Copy `storage/app/public/icons/wordpress/` from your machine to the same place on the server **before** seeding. The seeder uses those local icons when they're there, and falls back to the WordPress URLs when they're not.
- [ ] `php artisan migrate --seed`. This creates the roles and permissions and imports the WordPress tiles. Production gets **no** demo users or fake clicks: those only exist in my local database.
- [ ] `php artisan storage:link` (uploaded icons are served from `public/storage`)
- [ ] `php artisan intranet:grant-super-admin you@cranleigh.org`
- [ ] Add the Laravel scheduler cron (`* * * * * php artisan schedule:run`). It's needed once activity-log clean-up or click retention is scheduled.

### Health and monitoring
- [ ] `fredbradley/laravel-version-health-check` is installed, but `spatie/laravel-health` (which it needs) isn't set up yet. Configure it as in your other apps (a `HealthCheckServiceProvider` and the `/health` route), or remove both packages.
- [ ] Sentry? Other apps (e.g. the Pastoral Module) use `sentry/sentry-laravel`. Optional.
- [ ] Add the site to Icinga/Nagios monitoring, using `/up`.

### Cut-over
- [ ] Test on staging with a few staff from each school, signing in with Google for real.
- [ ] Settle the "rest of the WordPress site" decision (section 2) and set up any redirects.
- [ ] Point `intranet.cranleigh.org` at the new site on `csweb03`.
- [ ] Check Chrome still opens the intranet as its homepage (the group policy uses `intranet.cranleigh.org`, so it shouldn't need changing).
- [ ] Update the Google client's redirect URI to the production URL, if staging used a different one.
- [ ] Watch **Admin → Statistics** for the first few days to check clicks are being recorded.
- [ ] Keep the WordPress site read-only somewhere for a term before deleting it.
- [ ] Archive the old [cranleighschool/intranet](https://github.com/cranleighschool/intranet) repo on GitHub.

---

## 5. Stage 2 — staff choose their own homepage order

- [ ] **Decision:** what does a signed-in staff member see on `/`? Their own page (e.g. Senior Staff, based on their school), or still the four-tile chooser?
- [ ] **Decision:** do pupils sign in at all, or only staff?
- [ ] **Decision:** how do we know a person's school (Senior or Prep)? Options: a choice they make once, a Google group, or the Pastoral Module / iSAMS.
- [ ] Build: a `user_link_positions` table (`user_id`, `link_id`, `audience`, `position`), layered on top of the admin's order, so new links still appear for everyone.
- [ ] Build: drag-to-reorder on the public page when signed in (reuse `wire:sort` from `Admin\PageOrder`), plus a "Reset to default order" button.
- [ ] Build: optionally let people hide tiles they never use.
- [ ] Build: a "Sign in" link on the public header. This is a small design change from the WordPress site, so agree where it goes.
- [ ] Session length: staff stay signed in (Laravel's "remember me" is on), but check the school is happy with that on shared PCs.

## 6. Stage 3 — staff add their own links

- [ ] **Decision:** are custom links private to each person only, or can they be shared with a team or department?
- [ ] **Decision:** are icons uploaded, chosen from a library, or fetched from the site's favicon?
- [ ] Build: a `user_links` table (owned by a user, with title, URL, icon and colour), shown mixed in with the standard tiles and in the same custom order.
- [ ] Build: limits on how many links and what size of upload, plus the same URL checks as admin links (http/https only).
- [ ] Build: should clicks on personal links be counted? Probably yes, but kept apart from the main statistics.
- [ ] Admin: a way for super admins to see and remove inappropriate custom links.

---

## 7. Nice to have

- [ ] Branded error pages (403, 404, 500) using the intranet layout.
- [ ] A Content Security Policy (`spatie/laravel-csp`, as in raise-a-concern).
- [ ] Export statistics to CSV from **Admin → Statistics**.
- [ ] Show each link's activity log (who changed what) on its edit screen. The data is already being recorded.
- [x] Replace this repo's default Laravel `README.md` with a project README (install, deploy, admin guide).
