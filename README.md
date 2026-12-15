# Cranleigh Intranet

[![Tests](https://img.shields.io/github/actions/workflow/status/cranleighschool/intranet-laravel/tests.yml?branch=main&label=tests)](https://github.com/cranleighschool/intranet-laravel/actions/workflows/tests.yml)
[![Coverage](https://img.shields.io/endpoint?url=https%3A%2F%2Fraw.githubusercontent.com%2Fcranleighschool%2Fintranet-laravel%2Fbadges%2Fcoverage.json)](https://github.com/cranleighschool/intranet-laravel/actions/workflows/tests.yml)
[![Version](https://img.shields.io/github/v/release/cranleighschool/intranet-laravel?label=version)](https://github.com/cranleighschool/intranet-laravel/releases)
[![Deployment](https://img.shields.io/github/deployments/cranleighschool/intranet-laravel/production?label=deployment)](https://github.com/cranleighschool/intranet-laravel/deployments)

The Cranleigh School intranet: a set of pages of tiles that link staff and pupils to the systems they use every day (Google Mail, iSAMS, the VLE, SOCS and so on).

It replaces the old WordPress intranet ([cranleighschool/intranet](https://github.com/cranleighschool/intranet)) at [intranet.cranleigh.org](https://intranet.cranleigh.org). The public pages look the same as the WordPress site and keep its addresses, so bookmarks still work. Behind them is an admin area where school admins manage the tiles.

It's an internal site, and its home page is the default homepage in Chrome for everyone at the school.

- [What it does](#what-it-does)
- [Built with](#built-with)
- [Installing it locally](#installing-it-locally)
- [Configuration](#configuration)
- [Editing the intranet (admin guide)](#editing-the-intranet-admin-guide)
- [Deploying](#deploying)
- [Artisan commands](#artisan-commands)
- [Developing](#developing)
- [Roadmap](#roadmap)

## What it does

**Public pages** (no sign-in needed):

| Address | Page |
| --- | --- |
| `/` | Home page: four photos, one for each of the pages below |
| `/senior/staff`, `/senior/pupils`, `/prep/staff`, `/prep/pupils` | The four main pages of tiles |
| `/{address}`, e.g. `/e-safety-resources`, `/staff-information-hub`, `/safeguarding-videos` | Sub-pages: extra pages of tiles, opened from a tile on another page, with breadcrumbs back to it |
| `/privacy` | The privacy notice, linked from the footer of every page |

The old WordPress addresses `/senior/staff/staff-information-hub` and `/safeguarding-video` redirect to their sub-pages.

**Tiles.** Each tile (a "link") has a title, an icon, a background colour, and either a web address or a sub-page that it opens. One link can be on several pages, and each page has its own order. Every click on a tile is counted.

**Admin area** at `/admin`, for school admins: links, sub-pages, page order, click statistics, and (for super admins) users and roles.

**Analytics.** Google Analytics 4 runs on the public pages when `GOOGLE_ANALYTICS_ID` is set (see [Configuration](#configuration)). It isn't loaded on the admin pages.

**Privacy.** The privacy notice is in [`resources/markdown/privacy-notice.md`](resources/markdown/privacy-notice.md), shown at `/privacy`. It's Markdown, so it can be edited without touching any code. Its promises are kept by two jobs that run every night:
- clicks more than 12 months old are unlinked from the person who made them (`intranet:anonymise-clicks`)
- the record of admin changes is deleted after 12 months (`activitylog:clean`)

If you change what the intranet collects or how long it keeps it, update the notice too.

**Sign-in** is with Google Workspace (cranleigh.org accounts only). For now only admins need to sign in. See the [roadmap](#roadmap) for what's planned for everyone else.

The first time someone signs in, they're made a **Pupil** if their email address has a number in it (e.g. `24smithj@cranleigh.org`), and **Staff** if it doesn't. A super admin can change this afterwards, which is how to fix the few staff whose addresses have a number in them.

### Roles

| Role | Can |
| --- | --- |
| **Super Admin** | Everything, including managing users and roles |
| **Admin**, scoped to Senior School, Prep School, or both | Manage the links, pages and sub-pages of the school(s) they look after |
| **Staff** | Use the intranet (personal features are planned for Stage 2) |
| **Pupil** | Use the intranet |

Admin scoping works like this:
- A Prep admin can edit a link that is also on a Senior page, but can only add it to or remove it from Prep pages.
- An admin can only delete a link if every page it's on belongs to a school they manage. Otherwise they can just take it off their own pages.
- A sub-page shared by both schools can be edited by admins of either school, but only deleted by someone who manages both.

## Built with

- PHP 8.5, Laravel 13, Livewire 4 (admin area), Alpine.js
- Tailwind CSS 4 with the Cranleigh brand colours from [`@cranleighschool/tailwind`](https://www.npmjs.com/package/@cranleighschool/tailwind), built with Vite
- `laravel/socialite` for Google sign-in
- `spatie/laravel-permission` for roles, and `spatie/laravel-activitylog` for a record of who changed what
- Pest 4 for tests, Larastan (level 6) and Pint for code quality
- SQLite locally; MariaDB in production

## Installing it locally

You need PHP 8.5, Composer and Node. [Laravel Herd](https://herd.laravel.com) is the easiest way to get them. If the folder is in `~/Herd`, the site is served at `http://intranet-laravel.test` with no extra set-up.

```bash
git clone git@github.com:cranleighschool/intranet-laravel.git ~/Herd/intranet-laravel
cd ~/Herd/intranet-laravel
composer run setup
```

`composer run setup` installs the PHP and Node packages, creates `.env` from `.env.example`, generates the app key, creates the SQLite database and builds the CSS and JS.

Then fill the database with the tiles copied from the WordPress site, and link the storage folder so uploaded icons can be shown:

```bash
php artisan migrate:fresh --seed
```

```bash
php artisan storage:link
```

Optionally, copy the tile icons off the WordPress site so you aren't loading them from it. This downloads about 60 images into `storage/app/public/icons/wordpress/`. Re-seeding uses them automatically once they're there.

```bash
php artisan intranet:import-wordpress-images
```

### Signing in locally

You don't need Google keys to work locally:
1. Make yourself a super admin (the name is only needed the first time):

   ```bash
   php artisan intranet:grant-super-admin you@cranleigh.org --name="Your Name"
   ```

2. Go to `/login`. When `APP_ENV=local`, the page has a **"Local only: sign in as"** box that signs you in as any user in the database without a password. This route doesn't exist in any other environment.

### Running it while you work

```bash
composer run dev
```

This runs the Vite dev server (so CSS and Blade changes show straight away), the queue worker and the log viewer together. It also starts `php artisan serve` on port 8000, which you can ignore if you use Herd. If a change to the CSS doesn't show up, run `npm run build`.

## Configuration

All settings live in `.env`. Apart from the usual Laravel ones (`APP_URL`, `DB_*`, and so on), these are specific to the intranet:

| Key | What it's for |
| --- | --- |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | The OAuth client from Google Cloud Console. Step-by-step set-up is in [`todos.md`](todos.md), section 1. |
| `GOOGLE_ANALYTICS_ID` | The Google Analytics 4 measurement ID (`G-XXXXXXXXXX`), from **GA4 → Admin → Data streams**. Leave it empty to turn analytics off, as it is locally. |
| `INTRANET_GOOGLE_DOMAIN` | Only accounts on this Google Workspace domain can sign in. Default: `cranleigh.org`. |

Google sends people back to `APP_URL` + `/auth/google/callback` after they sign in, so the Google client's redirect URI must be exactly that, e.g. `https://intranet.cranleigh.org/auth/google/callback`. The site doesn't have to be reachable from outside school for this to work, because the redirect happens in the user's own browser.

Never commit `.env`. Keep the production secrets in the IT password vault.

## Editing the intranet (admin guide)

Sign in at `/login`, then use the **Admin** item in the intranet's menu, or go straight to `/admin`. You only see the pages of the school(s) you look after.

### Add or change a tile

**Admin → Links → + New link** (or **Edit** next to an existing link):
- **Title:** shown in the gold bar. Keep it short, because tiles don't wrap text.
- **Clicking the tile opens:** either *a web address* (it must start with `https://` or `http://`) or *a sub-page of the intranet*.
- **Icon / image:** PNG, JPG, GIF or WebP, up to 1 MB. A transparent PNG about 64px high works best. SVGs aren't accepted.
- **Background colour:** pick a Cranleigh brand swatch or any custom colour. The preview on the right updates as you go.
- **Pages (tags):** tick every page the tile should appear on. When you add a tile to a page, it goes at the end of that page.
- **Visible on the intranet:** untick this to hide the tile everywhere without deleting it.

On **Admin → Links**, the switch in the *Visible* column shows or hides a tile in one click, and **Delete** removes it from every page, together with its click statistics.

### Reorder a page

**Admin → Page order → (page)**, or **Tiles** next to a sub-page. Drag the tiles into order; changes save straight away. Hover over a tile to **Edit** it or **Remove** it from that page only.

### Sub-pages

A sub-page is a page of tiles of its own, such as *e-safety resources*, reached from a tile on another page.

1. **Admin → Sub-pages → + New sub-page.**
   - Give it a title.
   - Check its web address, which is filled in from the title (e.g. `recruitment-hub` gives `/recruitment-hub`).
   - Choose its school (Senior, Prep or both).
2. After saving, you land on its tile page. Use **Add a link** to put tiles on it.
3. Add a tile that opens it to the main page(s) it belongs on: create a link, choose *Clicking the tile opens: A sub-page of the intranet*, pick the sub-page, and tick the pages it goes on.

Things to know:
- **Breadcrumbs:** sub-pages show breadcrumbs (Home › Senior Pupils › e-safety resources) that lead back to the page the visitor came from.
- **Hiding:** hiding a sub-page also hides the tiles that open it.
- **Deleting:** you can't delete a sub-page while a tile still opens it, so change those tiles first.
- **Changing the address** breaks any bookmarks to the old one.
- **Reserved addresses:** a few addresses are used by the intranet itself (such as `admin`, `login` or `senior`) and can't be used.

### Statistics

**Admin → Statistics** shows clicks over the last 7 days, 30 days, 90 days, year or all time. You can see them for every page or for one page or sub-page, as a chart and as a table of links ranked by clicks. The **Dashboard** shows the 30-day summary.

### Users and roles (super admins)

**Admin → Users & roles** lists everyone who has signed in:
- **Change someone's access:** set them to Staff or Pupil, an Admin of one or both schools, or a Super Admin.
- **Set someone up before they sign in:** use **Add someone before they sign in**. They're matched by email address on their first Google sign-in.
- **Emergency access:** if nobody can get into the admin, a server admin can make someone a super admin. See [Handing over super admin](#handing-over-super-admin).

### System (super admins)

**Admin → System** runs server tasks without anyone having to sign in to the server. Each one is recorded in the activity log with who ran it.
- **Clear and rebuild caches** runs `optimize:clear` then `optimize`. Use it after changing `.env`, or when a change doesn't show up after an update. On a local copy it only clears them, so `.env` changes keep working.
- **Take the intranet down** (`down`) shows a maintenance page to everyone, with an optional message. Open pages check again every minute and come back by themselves. The admin area, sign-in and Livewire stay reachable (see `bootstrap/app.php`), so the same screen can bring it back.
- **Bring the intranet back up** (`up`).

### Handing over super admin

Super admins can make other people super admins in **Admin → Users & roles**, so normally that's all it takes. If the only super admin has left, or nobody can sign in to do it, someone with access to `csweb03` can do it from the command line:

1. Sign in to `csweb03` and go to the site's folder:

   ```bash
   cd /var/www/intranet
   ```

2. Make the new person a super admin. Run it as the `apache` user, so any log file it creates can still be written to by the website. `--name` is only needed if they've never signed in to the intranet:

   ```bash
   sudo -u apache php artisan intranet:grant-super-admin new.person@cranleigh.org --name="New Person"
   ```

3. They sign in at `https://intranet.cranleigh.org/login` with their Google account. Their account is matched by email address, so they get super admin straight away.
4. They can then go to **Admin → Users & roles** and change the person who left back to Staff, or remove their admin access.

The command only adds access. It never removes anyone's, so it's safe to run more than once.

## Deploying

The intranet is for internal use only. It runs on **`csweb03`**, a RHEL server, at `https://intranet.cranleigh.org`, using the school's wildcard certificate for `*.cranleigh.org`.

The home page (`/`) is the **default Chrome homepage for everyone at the school**, set by group policy. In practice:
- Every page someone lands on from Chrome must work without signing in. Keep it that way.
- If the site is down or slow, the whole school notices the next time they open Chrome. Deploy outside the start of the school day, and check the home page straight after.

There's no deploy script in this repo yet. Writing one is on the list in [`todos.md`](todos.md), section 4.

### What the server needs

- PHP 8.5 (on RHEL, from the Remi repository), PHP-FPM, and these extensions: `pdo_mysql`, `mbstring`, `xml`, `intl`, `curl`, `zip`, `bcmath`, `fileinfo`
- Composer
- Node and npm. `public/build` isn't committed, so the CSS and JS are built on the server.
- MariaDB (or MySQL)
- A web server: the steps below use Apache (`httpd`)

### First deploy

1. Create a MariaDB database and user for the intranet.
2. Clone the repo into place, for example `/var/www/intranet`, then install the packages and build the assets:

   ```bash
   composer install --no-dev --optimize-autoloader
   ```

   ```bash
   npm ci && npm run build
   ```

3. Copy `.env.example` to `.env` and set:
   - `APP_ENV=production` and `APP_DEBUG=false`
   - `APP_URL=https://intranet.cranleigh.org`. Use exactly this, because the Google sign-in callback address is built from it.
   - the `DB_*` details
   - `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`

   Then run `php artisan key:generate`.
4. Let the web server write to `storage/` and `bootstrap/cache/`. RHEL has SELinux turned on, so the folders also need the right label. The last command lets PHP connect to Google to finish signing people in:

   ```bash
   sudo chown -R apache:apache storage bootstrap/cache
   ```

   ```bash
   sudo chcon -R -t httpd_sys_rw_content_t storage bootstrap/cache
   ```

   ```bash
   sudo setsebool -P httpd_can_network_connect on
   ```

5. Add an Apache virtual host for `intranet.cranleigh.org`:
   - Point its `DocumentRoot` at the `public/` folder, with `AllowOverride All` so Laravel's `.htaccess` works.
   - Pass `.php` files to PHP-FPM.
   - For HTTPS, use the `*.cranleigh.org` wildcard certificate and key.
   - Redirect plain `http://` to `https://`.
6. Copy `storage/app/public/icons/wordpress/` from a machine that has run `intranet:import-wordpress-images`. Git doesn't hold uploaded files, so this has to be done by hand. Do it **before** seeding, so the tiles use the local icons.
7. Create the tables, roles and the tiles copied from WordPress:

   ```bash
   php artisan migrate --seed --force
   ```

8. Link the storage folder and make yourself a super admin:

   ```bash
   php artisan storage:link
   ```

   ```bash
   php artisan intranet:grant-super-admin you@cranleigh.org
   ```

9. Cache the configuration, routes and views. Run this again after every change to `.env`:

   ```bash
   php artisan optimize
   ```

10. Add the Laravel scheduler to the `apache` user's crontab: `* * * * * cd /var/www/intranet && php artisan schedule:run >> /dev/null 2>&1`. This runs the nightly clean-ups that the privacy notice promises, so don't skip it.
11. Point Nagios at `https://intranet.cranleigh.org/up`, which returns 200 when the app is running.

### Updating

```bash
git pull
```

```bash
composer install --no-dev --optimize-autoloader
```

```bash
npm ci && npm run build
```

```bash
php artisan migrate --force
```

```bash
php artisan optimize
```

To take the site down from the command line during an update, use the same maintenance page:

```bash
php artisan down --render=errors.503 --retry=60 --refresh=60
```

Then `php artisan up` when it's done. Without `--render`, visitors still see the maintenance page, but with the default message.

Never run `migrate:fresh` or `db:seed` in production: they would wipe or duplicate live data. The WordPress seeder is safe to run more than once, but it would put back any WordPress tiles that admins have since deleted or taken off a page, and reset their order.

Uploaded icons live in `storage/app/public` and aren't in git, so include that folder in the server's backups along with the database.

## Artisan commands

| Command | What it does |
| --- | --- |
| `php artisan intranet:grant-super-admin {email} {--name=}` | Make someone a super admin. Creates their account if they haven't signed in yet. |
| `php artisan intranet:import-wordpress-images` | Copy tile icons and home page photos from the WordPress site into this app. Skips files already copied. |
| `php artisan intranet:anonymise-clicks` | Unlink clicks more than 12 months old from the person who made them. Runs every night at 02:00. |
| `php artisan activitylog:clean --force` | Delete records of admin changes more than 365 days old. Runs every night at 02:15. |
| `php artisan db:seed --class=WordPressLinksSeeder` | Import the WordPress tiles and the sub-pages that replace WordPress pages (e-safety resources, Staff Information Hub, Safeguarding Training Videos) from `database/data/wordpress-links.json`. |

The nightly jobs are set in `routes/console.php`. `php artisan schedule:list` shows when they'll next run.

## Developing

### Tests and code quality

```bash
php artisan test --compact
```

```bash
vendor/bin/pint
```

```bash
vendor/bin/phpstan analyse
```

Tests use an in-memory SQLite database, so they never touch your local data. Add or update a test with any change in behaviour.

### GitHub Actions

- **Tests** (`.github/workflows/tests.yml`) runs on every push to `main` and every pull request:
  - it installs the packages and builds the CSS and JS
  - it checks the code style with Pint and runs Larastan
  - it runs the tests and fails if coverage drops below 80%
  - after a passing run on `main`, it updates the coverage badge (stored on the `badges` branch)
- **Bump version** (`.github/workflows/versionbump.yml`) tags each commit on `main` that passes the tests with the next patch version (`v1.2.3` → `v1.2.4`), and publishes a GitHub release with the commits since the last one. Put `#minor` or `#major` in a commit message for a bigger step, or tag a commit by hand, and it won't add a patch tag on top.
- **Dependabot** (`.github/dependabot.yml`) opens pull requests each month for new versions of the GitHub Actions, the Composer packages and the npm packages.

### Where things are

| Path | What's there |
| --- | --- |
| `routes/web.php` | All routes. The sub-page catch-all `/{address}` is registered last, so it never hides another route. |
| `app/Enums/Audience.php` | The four main pages |
| `app/Enums/School.php` | The two schools |
| `app/Enums/Role.php` | The roles |
| `app/Models/Link.php` | A tile |
| `app/Models/Placement.php` | A tile's place and position on one page |
| `app/Models/SubPage.php` | A sub-page, and its breadcrumb trail |
| `app/Models/LinkClick.php` | One recorded click |
| `app/Contracts/TilePage.php`, `app/Support/TilePages.php` | What main pages and sub-pages have in common, and how to look one up by its key (`senior-staff`, `sub-page-3`) |
| `app/Http/Controllers/` | The public pages, the click recorder, and Google sign-in |
| `app/Livewire/Admin/` | The admin screens (one Livewire component each) |
| `app/Policies/` | Who can edit or delete links and sub-pages |
| `app/Services/LinkStatistics.php` | The click counts behind the dashboard and statistics |
| `resources/views/layouts/intranet.blade.php` | The public layout (header, menu and footer copied from the WordPress theme) |
| `resources/views/layouts/admin.blade.php` | The admin layout |
| `resources/views/components/tile.blade.php` | The tile markup |
| `resources/js/app.js` | Click tracking |
| `database/data/wordpress-links.json` | The tiles copied from the WordPress site (December 2026), used by the seeder |
| `resources/markdown/privacy-notice.md` | The privacy notice |
| `resources/views/errors/404.blade.php`, `503.blade.php` | The not-found and maintenance pages. The maintenance page has inline styles, because it's shown without booting the app. |
| `resources/views/components/google-analytics.blade.php` | The Google Analytics 4 tag |
| `routes/console.php` | The nightly clean-up jobs |

**Click tracking:**
- Each tile's link stays the real destination, so copying the link and opening it in a new tab both work.
- A small script sends a beacon to `POST /links/{link}/click` as the browser leaves the page.
- That route skips CSRF checks, because intranet pages are often left open all day. Instead it only accepts same-origin requests and is rate-limited.

## Roadmap

[`todos.md`](todos.md) has everything still to do before and after going live: Google Cloud set-up, open decisions, content tidy-up and the go-live checklist. It also covers the next stages:

- **Stage 2:** staff sign in with Google and arrange the tiles on their own homepage.
- **Stage 3:** signed-in staff add their own links.
