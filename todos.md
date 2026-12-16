# Cranleigh Intranet (Laravel) — To-Do

What's left to take this from "Stage 1 built locally" to live, then on to Stages 2 and 3.
Tick things off as you go. Items marked **Decision** need you (or someone else) to choose before the code can be finished.

---

## 1. Google SSO (Google Cloud Console)

Sign-in is already built (`app/Http/Controllers/Auth/GoogleController.php`). It needs an OAuth client from Google, and the keys in `.env`.

### 1a. Create (or choose) a Cloud project

- [x] Go to <https://console.cloud.google.com> and sign in with a **cranleigh.org** account that can create projects in the organisation.
- [x] Project picker (top left) → **New project**.
  - Name: `Cranleigh Intranet`
  - Organisation: `cranleigh.org` (important: the app has to belong to the organisation to be "Internal", see 1b)
  - Location: the organisation, or the folder your other school apps live in
- [x] Alternatively, reuse the Cloud project the Diploma app uses and just add a new client in step 1d. A separate project keeps things tidier.
- [x] No APIs need enabling: sign-in only uses the `openid`, `email` and `profile` scopes.

### 1b. Branding and audience (the "consent screen")

Google now calls this the **Google Auth Platform** (left menu: Branding, Audience, Clients, Data Access). Older guides call it the "OAuth consent screen".

- [x] **Google Auth Platform → Get started** (or **Branding**):
  - App name: `Cranleigh Intranet`
  - User support email: an IT group address rather than a person
  - Logo: optional. Skip it unless you want it, because a logo can trigger Google's review on some setups.
  - App home page: `https://intranet.cranleigh.org`
  - Authorised domains: `cranleigh.org`
  - Developer contact email: the IT group address again
- [x] **Audience → User type: Internal**
  - Only accounts in the cranleigh.org Workspace can sign in, staff and pupils alike.
  - Internal apps need no Google verification and no test-user list.
  - The app also checks the domain itself, so a personal Gmail account is refused even if this is set wrong.
- [x] **Data Access → Add or remove scopes:** tick `openid`, `.../auth/userinfo.email` and `.../auth/userinfo.profile`. They're all "non-sensitive", so no review is needed.

### 1c. Decide the URLs

Google only accepts redirect URIs that use **HTTPS on a real public domain**. The one exception is `http://localhost`. That means `intranet-laravel.test` **cannot** be used as a redirect URI, even with `herd secure`, because `.test` isn't a public domain.

| Where | Redirect URI |
|---|---|
| Production | `https://intranet.cranleigh.org/auth/google/callback` |
| Staging (see section 4) | `https://intranet-new.cranleigh.org/auth/google/callback` (or whichever name you pick) |
| Local, if you really need Google locally | `http://localhost:8000/auth/google/callback` (run `php artisan serve` and set `APP_URL=http://localhost:8000`) |

Locally you usually won't need Google at all: when `APP_ENV=local`, the login page has a "sign in as" box.

### 1d. Create the OAuth client

- [x] **Google Auth Platform → Clients → Create client**
  - Application type: **Web application**
  - Name: `Intranet – production` (make a second one called `Intranet – staging/local` with the other URIs, so you can delete either without breaking the other)
  - Authorised JavaScript origins: leave empty. Sign-in happens on the server, so none are needed.
  - Authorised redirect URIs: the URI(s) from 1c
- [x] Click **Create**, then **download the JSON** or copy the **Client ID** and **Client secret** straight away. The new console only shows the secret in full once.
- [ ] Store the secret somewhere safe, such as the IT password vault. Never commit it to git.

### 1e. Put the keys in `.env`

```dotenv
GOOGLE_CLIENT_ID=xxxxxxxx.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=GOCSPX-xxxxxxxx
INTRANET_GOOGLE_DOMAIN=cranleigh.org
```

The callback address is always `APP_URL` + `/auth/google/callback`, so `APP_URL` must be exactly the address registered in 1c (e.g. `https://intranet.cranleigh.org`).

- [x] On the server, run `php artisan config:cache` after editing `.env`.

### 1f. Test it

- [x] Visit `/login` → **Sign in with Google** → choose a cranleigh.org account. It should return you to the home page, signed in.
- [x] Check the `users` table has your row with a `google_id`, and the `staff` role.
- [x] Give yourself super admin: `php artisan intranet:grant-super-admin you@cranleigh.org`
- [x] Visit `/admin`.
- [ ] Try a personal Gmail account. It should be refused with "Please sign in with your Cranleigh Google account."
- [x] Troubleshooting:
  - `redirect_uri_mismatch`: the URI in Google must be exactly `APP_URL` + `/auth/google/callback`, including `https` and no trailing slash.
  - `admin_policy_enforced` / "access blocked": in the **Workspace Admin console → Security → API controls → App access control**, mark the new client as **Trusted**. This only happens if the school blocks unconfigured third-party apps.
  - Behind a proxy or load balancer and the callback goes to `http://`: set the trusted proxies in `bootstrap/app.php` (`$middleware->trustProxies(at: '*')`).

---

## 2. Decisions

- [x] **Decision — pupil accounts:** anyone whose email address has a number in it is made a *Pupil* on first sign-in; everyone else is *Staff*. The few staff with a number in their address are changed to Staff by hand under **Admin → Users & roles** after they first sign in.
- [x] **Decision — first admins:** the project owner is the first Super Admin (given with `intranet:grant-super-admin` on the first deploy). They add the Prep and Senior admins under **Admin → Users & roles** when needed. The README's "Handing over super admin" section explains how a server admin can make someone else a super admin from the command line, for example if the owner leaves the school.
- [x] **Decision — the rest of the WordPress site:** pages that are just tiles become sub-pages, as e-safety resources did. Everything else is retired.
  - e-safety resources → sub-page at `/e-safety-resources` (6 tiles).
  - Staff Information Hub → sub-page at `/staff-information-hub` (4 tiles). The old `/senior/staff/staff-information-hub` redirects there.
  - Safeguarding video(s) → one sub-page, "Safeguarding Training Videos", at `/safeguarding-videos`. The old `/safeguarding-video` already redirected there on WordPress, and still does. The Senior Staff and Prep Staff tiles both open it.
  - Retired, with nothing to move: policies, IT forms, the eco pledge, calendar and iSAMS events pages.
- [x] **Decision — analytics:** GA4. The tag is in the public layout and turns on when `GOOGLE_ANALYTICS_ID` is set (section 4).
- [x] **Decision — click data retention:** clicks are unlinked from the person who made them after 12 months, by `intranet:anonymise-clicks` every night. The record of admin changes is deleted after 12 months by `activitylog:clean`. Both are in the draft privacy notice at `/privacy`.
- [ ] **Privacy notice:** send the draft (`resources/markdown/privacy-notice.md`, or `/privacy` on staging) to the Data Protection Officer.
  - Fill in everything in [square brackets]: the school's legal name, the DPO's contact details, the lawful basis, links to the main privacy notices, how long web server logs are kept, and when accounts are deleted after someone leaves.
  - Ask whether the Google Analytics cookies need a consent banner, or whether the exemption for cookies used only for statistics covers them. Pupils use the site too.
  - Remove the "Draft" box at the top before go-live.
  - Decide what happens to the accounts of people who leave. Nothing deletes them yet. Ask me to add a clean-up once decided.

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
- [ ] **Safeguarding Training Videos sub-page:** add its 3 video tiles by hand (Admin → Sub-pages → Tiles → Add a link): *All Staff*, *Visiting Music Teachers* and *Bursarial*. Copy the Vimeo links from the old page, `intranet.cranleigh.org/safeguarding-videos/`. They're unlisted videos, so they aren't in the seed data in this public repo. The first two have images on the old page (`2025/09/allstaff-290x145.jpg` and `2025/09/vmt-290x145.jpg`).
- [ ] **Staff Information Hub sub-page:** check its 4 Firefly links still work. Run `php artisan intranet:import-wordpress-images` again to copy its icons.
- [ ] **Recruitment hub:** create it under **Admin → Sub-pages → New sub-page**, add its links from the sub-page's **Tiles → Add a link**, then add a tile that opens it (a new link, "Clicking the tile opens: A sub-page") to the main page(s) it belongs on.

---

## 4. Getting it live

### Code and hosting
- [x] `git init`, create `cranleighschool/intranet-laravel` on GitHub, and push. Check that `.env` isn't committed.
- [x] House style: commit the built CSS and JS so the server needs no Node. `public/build` is committed, a pre-commit hook rebuilds it, and the Tests workflow checks it's up to date.
- [x] Deploys: `deploy/intranet-deploy.sh` runs on `csweb03` from a systemd timer, installs each new GitHub release into its own folder and switches over with no downtime (README, "How deploys work"). It updates itself and its systemd units from each new release.
- [x] `csweb03` (RHEL): PHP 8.5, PHP-FPM and Composer were already there (no Node or git needed).
- [x] Database: create a MariaDB database and user (SQLite is only for local).
- [ ] Create a fine-grained GitHub token with **Deployments: Read and write** on `cranleighschool/intranet-laravel` only, for `/etc/intranet-deploy.conf`. It lets the README's deployment badge show each deploy, and lifts GitHub's limit of 60 lookups an hour, which the school's shared internet address could use up. Store it in the IT password vault, and note when it expires.

### First deploy
Follow the README's "Setting up the server (once)". In order:
- [x] Folders, SELinux labels and `shared/.env` with the Google keys from section 1. (`GOOGLE_ANALYTICS_ID` is its own item below.)
- [x] Install the deploy script, `/etc/intranet-deploy.conf` and the systemd units, then run `sudo intranet-deploy` by hand.
- [x] Apache virtual host for the staging name `intranet-new.cranleigh.org`: document root `/var/www/vhosts/intranet-laravel/current/public`, wildcard certificate, with `ENVIRONMENT_URL` and `HEALTH_URL` to match.
- [x] `127.0.0.1 intranet-new.cranleigh.org` in `/etc/hosts`, so the deploy's health check reaches the server. Its DNS doesn't know the staging name, and without this every deploy is switched back.
- [x] Copy `storage/app/public/icons/wordpress/` from your machine to `shared/storage/app/public/icons/wordpress/` **before** seeding. The seeder uses those local icons when they're there, and falls back to the WordPress URLs when they're not.
- [x] `php artisan db:seed --force`, then `intranet:grant-super-admin`. Production gets **no** demo users or fake clicks: those only exist in my local database.
- [x] Add the Laravel scheduler cron for the `apache` user, in `/etc/cron.d/intranet`. It runs the nightly clean-ups the privacy notice promises.
- [x] `sudo systemctl enable --now intranet-deploy.timer`, then push a small change and check it goes live within about 5 minutes, and that the deployment badge turns green.
- [x] Try `sudo intranet-deploy rollback` once, then `sudo intranet-deploy` to go forward again.
- [x] Slack alerts for failed deploys: `NOTIFY_SLACK_WEBHOOK` in `/etc/intranet-deploy.conf`, checked with `sudo intranet-deploy test-alert`.
- [ ] Install `intranet-deploy` by hand one last time (v0.0.11 or later, which updates itself), then check the next push goes live within about 5 minutes with nothing done on the server, and the footer badge shows the new release.
- [ ] Optional: email alerts. `NOTIFY_EMAIL` needs postfix to have a relay: the server's DNS sends `cranleigh.org` mail to an old internal mail server that doesn't answer. Set `relayhost` to the school's relay or Google's SMTP relay, or stay with Slack.
- [ ] Google Analytics: create a GA4 property and a web data stream for `https://intranet.cranleigh.org`, put its measurement ID (`G-…`) in `shared/.env` as `GOOGLE_ANALYTICS_ID`, and clear and rebuild the caches. In GA4, set **Data retention** to match the privacy notice.

### Health and monitoring
- [ ] `fredbradley/laravel-version-health-check` is installed, but `spatie/laravel-health` (which it needs) isn't set up yet. Configure it as in your other apps (a `HealthCheckServiceProvider` and the `/health` route), or remove both packages.
- [ ] Sentry? Other apps (e.g. the Pastoral Module) use `sentry/sentry-laravel`. Optional.
- [ ] Add the site to Icinga/Nagios monitoring, using `/up`.

### Cut-over
- [ ] Test on staging with a few staff from each school, signing in with Google for real.
- [ ] Tell staff that the retired WordPress pages (policies, IT forms, the eco pledge, calendar and iSAMS events) are going.
- [ ] Point `intranet.cranleigh.org` at the new site on `csweb03`: turn off the WordPress vhost, change `intranet-new` to `intranet` in the vhost, `APP_URL` in `shared/.env`, and `ENVIRONMENT_URL` and `HEALTH_URL` in `/etc/intranet-deploy.conf`, and add `intranet.cranleigh.org` to the `/etc/hosts` line. Then `php artisan optimize` and reload Apache.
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
