# Cranleigh Intranet

The Cranleigh School intranet: a set of pages of tiles that link staff and pupils to the systems they use every day (Google Mail, iSAMS, the VLE, SOCS and so on).

It replaces the WordPress intranet at [intranet.cranleigh.org](https://intranet.cranleigh.org) (theme `intranet-2025`). The public pages look the same as the WordPress site and keep its addresses, so bookmarks still work. Behind them is an admin area where school admins manage the tiles.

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
| `/{address}`, e.g. `/e-safety-resources` | Sub-pages: extra pages of tiles, opened from a tile on another page, with breadcrumbs back to it |

**Tiles.** Each tile (a "link") has a title, an icon, a background colour, and either a web address or a sub-page that it opens. One link can be on several pages, and each page has its own order. Every click on a tile is counted.

**Admin area** at `/admin`, for school admins: links, sub-pages, page order, click statistics, and (for super admins) users and roles.

**Sign-in** is with Google Workspace (cranleigh.org accounts only). For now only admins need to sign in. See the [roadmap](#roadmap) for what's planned for everyone else.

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
- SQLite locally; MySQL/MariaDB in production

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
| `GOOGLE_REDIRECT_URI` | Defaults to `${APP_URL}/auth/google/callback`. It must match the redirect URI on the Google client exactly. |
| `INTRANET_GOOGLE_DOMAIN` | Only accounts on this Google Workspace domain can sign in. Default: `cranleigh.org`. |
| `INTRANET_PUPIL_EMAIL_PATTERN` | A regular expression. Anyone signing in for the first time whose email matches it gets the Pupil role; everyone else gets Staff. Leave it empty to make everyone Staff. |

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
- **Emergency access:** if nobody can get into the admin, run `php artisan intranet:grant-super-admin` on the server.

## Deploying

The production site runs on the school's Plesk server, like our other Laravel apps. There's no deploy script in this repo yet: copying and adapting `deploy.sh` from `day-plus-booker` is on the list in [`todos.md`](todos.md), section 4.

### First deploy

1. In Plesk, create the site with PHP 8.5 and an HTTPS certificate. Point its document root at `public/`.
2. Create a MySQL/MariaDB database and user.
3. Clone this repo onto the server, then install the packages and build the assets. `public/build` isn't committed, so the server needs Node for the last two commands:

   ```bash
   composer install --no-dev --optimize-autoloader
   ```

   ```bash
   npm ci
   ```

   ```bash
   npm run build
   ```

4. Copy `.env.example` to `.env` and set:
   - `APP_ENV=production`, `APP_DEBUG=false` and `APP_URL`
   - the `DB_*` details
   - the Google keys and `INTRANET_PUPIL_EMAIL_PATTERN`

   Then run `php artisan key:generate`.
5. Copy `storage/app/public/icons/wordpress/` from a machine that has run `intranet:import-wordpress-images`. Git doesn't hold uploaded files, so this has to be done by hand. Do it **before** seeding, so the tiles use the local icons.
6. Create the tables, roles and the tiles copied from WordPress:

   ```bash
   php artisan migrate --seed --force
   ```

7. Link the storage folder and make yourself a super admin:

   ```bash
   php artisan storage:link
   ```

   ```bash
   php artisan intranet:grant-super-admin you@cranleigh.org
   ```

8. Cache the configuration, routes and views (run this again after every change to `.env`):

   ```bash
   php artisan optimize
   ```

9. Add the Laravel scheduler to cron: `* * * * * cd /path/to/site && php artisan schedule:run >> /dev/null 2>&1`.
10. For uptime monitoring, use `/up`.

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

Never run `migrate:fresh` or `db:seed` in production: they would wipe or duplicate live data. The WordPress seeder is safe to run more than once, but it would put back any WordPress tiles that admins have since deleted or taken off a page, and reset their order.

Uploaded icons live in `storage/app/public` and aren't in git, so include that folder in the server's backups along with the database.

## Artisan commands

| Command | What it does |
| --- | --- |
| `php artisan intranet:grant-super-admin {email} {--name=}` | Make someone a super admin. Creates their account if they haven't signed in yet. |
| `php artisan intranet:import-wordpress-images` | Copy tile icons and home page photos from the WordPress site into this app. Skips files already copied. |
| `php artisan db:seed --class=WordPressLinksSeeder` | Import the WordPress tiles and the e-safety sub-page from `database/data/wordpress-links.json`. |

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

**Click tracking:**
- Each tile's link stays the real destination, so copying the link and opening it in a new tab both work.
- A small script sends a beacon to `POST /links/{link}/click` as the browser leaves the page.
- That route skips CSRF checks, because intranet pages are often left open all day. Instead it only accepts same-origin requests and is rate-limited.

## Roadmap

[`todos.md`](todos.md) has everything still to do before and after going live: Google Cloud set-up, open decisions, content tidy-up and the go-live checklist. It also covers the next stages:

- **Stage 2:** staff sign in with Google and arrange the tiles on their own homepage.
- **Stage 3:** signed-in staff add their own links.
