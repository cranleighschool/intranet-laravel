#!/usr/bin/env bash
#
# Deploys the Cranleigh Intranet on csweb03 from its GitHub releases.
#
#   intranet-deploy             Deploy the latest release, if it isn't live already. The systemd timer runs this.
#   intranet-deploy v1.2.3      Deploy a particular release, e.g. to go forward again after a rollback.
#   intranet-deploy rollback    Switch back to the previous release. Doesn't undo its migrations.
#   intranet-deploy status      Show the live release and the ones kept on disk.
#   intranet-deploy test-alert  Send a test alert to Slack and/or email, to check the settings.
#
# Deploying the latest release first installs that release's own copy of this script, and once it's live, its
# systemd units, so fixes to deploying arrive the same way as everything else. Deploying an older release doesn't.
#
# When the timer's deploy fails, intranet-deploy-failed.service sends an alert (see NOTIFY_* in the settings).
# A release that failed isn't retried by the timer, so one broken release means one alert, not one every
# 5 minutes. Deploying it by name tries it again.
#
# Each release goes into its own folder, and the "current" link is switched to it in one step once it's ready,
# so visitors never see a half-deployed site. The web server's document root is $DEPLOY_ROOT/current/public.
#
#   $DEPLOY_ROOT/
#   ├── releases/v1.2.3/   one folder per release (the newest $KEEP_RELEASES by version are kept)
#   ├── shared/.env        linked into every release
#   ├── shared/storage/    linked into every release (uploads, logs, sessions)
#   └── current -> releases/v1.2.3
#
# Settings come from /etc/intranet-deploy.conf (see deploy/intranet-deploy.conf.example).
# Install: sudo install -m 755 deploy/intranet-deploy.sh /usr/local/sbin/intranet-deploy

set -euo pipefail

CONFIG_FILE="${INTRANET_DEPLOY_CONFIG:-/etc/intranet-deploy.conf}"
if [ -r "$CONFIG_FILE" ]; then
    # shellcheck source=/dev/null
    . "$CONFIG_FILE"
fi

DEPLOY_ROOT="${DEPLOY_ROOT:-/var/www/vhosts/intranet-laravel}"
GITHUB_REPO="${GITHUB_REPO:-cranleighschool/intranet-laravel}"
GITHUB_TOKEN="${GITHUB_TOKEN-}"                # Only needed to record deployments (the README's badge).
ENVIRONMENT_URL="${ENVIRONMENT_URL:-https://intranet.cranleigh.org}"
HEALTH_URL="${HEALTH_URL-}"                    # Checked after switching; a failure switches back.
WEB_USER="${WEB_USER-apache}"                  # Runs artisan. Set it empty to run as whoever runs this script.
PHP_FPM_SERVICE="${PHP_FPM_SERVICE-php-fpm}"   # Reloaded to clear OPcache. Set it empty to skip.
KEEP_RELEASES="${KEEP_RELEASES:-5}"
PHP="${PHP:-php}"                              # PHP 8.5 command or path.
COMPOSER="${COMPOSER:-composer}"               # Composer's command or path. It's run with $PHP.
NOTIFY_SLACK_WEBHOOK="${NOTIFY_SLACK_WEBHOOK-}" # A Slack incoming webhook URL for alerts.
NOTIFY_EMAIL="${NOTIFY_EMAIL-}"                # An address for alerts. Needs a working mail or sendmail command.
NOTIFY_ON_SUCCESS="${NOTIFY_ON_SUCCESS-no}"    # yes: also say when a new release goes live.
SCRIPT_PATH="${SCRIPT_PATH-/usr/local/sbin/intranet-deploy}"  # Kept up to date from each release. Empty: never.
SYSTEMD_DIR="${SYSTEMD_DIR-/etc/systemd/system}"             # Units kept up to date from each release. Empty: never.

# Composer needs a home for its cache and settings, and systemd doesn't set HOME for the timer's runs.
export COMPOSER_HOME="${COMPOSER_HOME:-${HOME:-/root}/.config/composer}"

RELEASES="$DEPLOY_ROOT/releases"
SHARED="$DEPLOY_ROOT/shared"
CURRENT="$DEPLOY_ROOT/current"
FAILED_RELEASE_FILE="$DEPLOY_ROOT/.failed-release"  # The last release that failed, so the timer skips it.
LAST_ALERT_FILE="$DEPLOY_ROOT/.last-alert"          # The last failure alerted, so a repeat isn't sent again.
API="https://api.github.com/repos/$GITHUB_REPO"

DEPLOYMENT_ID=""
NEW_RELEASE=""
SWITCHED_FROM=""

log() { echo "[intranet-deploy] $*"; }
fail() { echo "[intranet-deploy] $*" >&2; exit 1; }

# Runs a command as the web server's user, so the files it writes (logs, caches) stay writable by the site.
as_web_user() {
    if [ -n "$WEB_USER" ] && [ "$(id -un)" != "$WEB_USER" ]; then
        runuser -u "$WEB_USER" -- "$@"
    else
        "$@"
    fi
}

github() {
    local method="$1" path="$2" body="${3:-}"
    local args=(-fsSL --max-time 30 -X "$method" -H "Accept: application/vnd.github+json" -H "X-GitHub-Api-Version: 2022-11-28")
    [ -n "$GITHUB_TOKEN" ] && args+=(-H "Authorization: Bearer $GITHUB_TOKEN")
    [ -n "$body" ] && args+=(-d "$body")
    curl "${args[@]}" "$API$path"
}

# Reads one field from the JSON on stdin. PHP is on the server anyway, so this needs no jq.
json_field() {
    "$PHP" -r '$d = json_decode(stream_get_contents(STDIN), true); echo $d[$argv[1]] ?? "";' "$1"
}

json_string() {
    "$PHP" -r 'echo json_encode($argv[1]);' "$1"
}

live_release() {
    if [ -L "$CURRENT" ]; then basename "$(readlink "$CURRENT")"; fi
}

# The rename makes the switch atomic: the link is never missing, even for a moment.
point_current_at() {
    ln -sfn "releases/$1" "$CURRENT.next"
    "$PHP" -r 'rename($argv[1], $argv[2]) || exit(1);' "$CURRENT.next" "$CURRENT"
}

reload_php() {
    if [ -n "$PHP_FPM_SERVICE" ] && command -v systemctl > /dev/null 2>&1; then
        systemctl reload "$PHP_FPM_SERVICE"
    fi
}

# Records the deploy on GitHub, for the README's deployment badge. Skipped without a token; never fatal.
start_deployment() {
    [ -n "$GITHUB_TOKEN" ] || return 0
    local body
    body="{\"ref\":$(json_string "$1"),\"environment\":\"production\",\"auto_merge\":false,\"required_contexts\":[],\"description\":\"intranet-deploy on $(hostname -s)\"}"
    DEPLOYMENT_ID="$(github POST /deployments "$body" | json_field id)" || DEPLOYMENT_ID=""
    deployment_status in_progress "Deploying $1"
}

deployment_status() {
    [ -n "$DEPLOYMENT_ID" ] || return 0
    local body="{\"state\":\"$1\",\"description\":$(json_string "$2"),\"environment_url\":$(json_string "$ENVIRONMENT_URL")}"
    github POST "/deployments/$DEPLOYMENT_ID/statuses" "$body" > /dev/null || log "Couldn't record the deployment status on GitHub."
}

# Sends an alert to Slack and/or by email, whichever are set up. Returns failure if nothing was sent, but
# callers never let that stop a deploy.
notify() {
    local subject="$1" body="$2" sent=""
    if [ -n "$NOTIFY_SLACK_WEBHOOK" ]; then
        local text="*$subject*"
        if [ -n "$body" ]; then text="$text"$'\n```\n'"$body"$'\n```'; fi
        if curl -fsS --max-time 15 -H "Content-Type: application/json" -d "{\"text\":$(json_string "$text")}" \
            "$NOTIFY_SLACK_WEBHOOK" > /dev/null; then
            sent=1
        else
            log "Couldn't send the Slack alert."
        fi
    fi
    if [ -n "$NOTIFY_EMAIL" ]; then
        if command -v mail > /dev/null 2>&1; then
            if printf '%s\n' "$body" | mail -s "$subject" "$NOTIFY_EMAIL"; then sent=1; else log "Couldn't send the email alert."; fi
        elif [ -x /usr/sbin/sendmail ]; then
            if printf 'To: %s\nSubject: %s\n\n%s\n' "$NOTIFY_EMAIL" "$subject" "$body" | /usr/sbin/sendmail -t; then
                sent=1
            else
                log "Couldn't send the email alert."
            fi
        else
            log "NOTIFY_EMAIL is set, but there's no mail or sendmail command to send it with."
        fi
    fi
    [ -n "$sent" ]
}

# Run by intranet-deploy-failed.service after the timer's deploy fails. Sends the end of that run's log.
notify_failure() {
    local invocation output last
    invocation="$(systemctl show -p InvocationID --value intranet-deploy.service 2> /dev/null || true)"
    if [ -n "$invocation" ]; then
        output="$(journalctl "_SYSTEMD_INVOCATION_ID=$invocation" -o cat --no-pager 2> /dev/null | tail -n 25 || true)"
    else
        output="$(journalctl -u intranet-deploy.service -n 25 -o cat --no-pager 2> /dev/null || true)"
    fi

    # The same failure again (e.g. GitHub unreachable for an hour) is only alerted once, until a run succeeds.
    last="$(printf '%s\n' "$output" | grep '^\[intranet-deploy\]' | tail -n 1 || true)"
    if [ -n "$last" ] && [ -r "$LAST_ALERT_FILE" ] && [ "$(cat "$LAST_ALERT_FILE")" = "$last" ]; then
        log "Already alerted about this failure."
        return 0
    fi

    local live
    live="$(live_release || true)"
    notify "The intranet deploy failed on $(hostname -s)" "$output

Live release: ${live:-nothing}. Full log: journalctl -u intranet-deploy" || log "No alert was sent. Set NOTIFY_SLACK_WEBHOOK or NOTIFY_EMAIL in $CONFIG_FILE."
    printf '%s\n' "$last" > "$LAST_ALERT_FILE"
}

# Installs the release's own copy of this script, then runs that copy for the deploy instead, so a fix to
# deploying works on the release that brings it. Never fatal: if anything goes wrong, this copy carries on.
update_self() {
    local tag="$1" new
    if [ -z "$SCRIPT_PATH" ] || [ ! -f "$SCRIPT_PATH" ] || [ -n "${INTRANET_DEPLOY_UPDATED-}" ]; then return 0; fi
    new="$(mktemp "$SCRIPT_PATH.XXXXXX")" || return 0
    if ! curl -fsSL --max-time 30 -o "$new" "https://raw.githubusercontent.com/$GITHUB_REPO/$tag/deploy/intranet-deploy.sh"; then
        rm -f "$new"
        log "Couldn't download $tag's copy of intranet-deploy, so deploying with this one."
        return 0
    fi
    if cmp -s "$new" "$SCRIPT_PATH"; then
        rm -f "$new"
        return 0
    fi
    if ! bash -n "$new"; then
        rm -f "$new"
        log "$tag's copy of intranet-deploy has a syntax error, so deploying with this one."
        return 0
    fi
    chmod 755 "$new"
    # Renamed into place, not copied over: bash reads a script as it runs it, so this copy must stay intact.
    mv -f "$new" "$SCRIPT_PATH"
    log "Installed $tag's copy of intranet-deploy. Deploying with it."
    INTRANET_DEPLOY_UPDATED=1 INTRANET_DEPLOY_LATEST=1 exec "$SCRIPT_PATH" "$tag"
}

# Installs the release's systemd units that are new or have changed. Never fatal.
update_units() {
    local dir="$1" unit name changed=""
    if [ -z "$SYSTEMD_DIR" ] || [ ! -d "$SYSTEMD_DIR" ]; then return 0; fi
    for unit in "$dir"/deploy/*.service "$dir"/deploy/*.timer; do
        [ -f "$unit" ] || continue
        name="$(basename "$unit")"
        if ! cmp -s "$unit" "$SYSTEMD_DIR/$name"; then
            if cp "$unit" "$SYSTEMD_DIR/$name"; then
                changed=1
                log "Installed $name."
            else
                log "Couldn't install $name."
            fi
        fi
    done
    if [ -n "$changed" ] && command -v systemctl > /dev/null 2>&1; then
        systemctl daemon-reload || log "Couldn't reload systemd after installing the units."
    fi
}

# Puts things back as they were, then ends the script (it must exit: errexit alone isn't reliable inside a trap).
on_error() {
    local line="$1"
    trap - ERR
    if [ -n "$SWITCHED_FROM" ]; then
        log "Switching back to $SWITCHED_FROM."
        { point_current_at "$SWITCHED_FROM" && reload_php; } || log "Couldn't switch back. Check $CURRENT by hand."
    fi
    if [ -n "$NEW_RELEASE" ] && [ "$(live_release || true)" != "$NEW_RELEASE" ]; then
        rm -rf "${RELEASES:?}/$NEW_RELEASE" || true
        printf '%s\n' "$NEW_RELEASE" > "$FAILED_RELEASE_FILE" || true
    fi
    deployment_status failure "Failed at line $line" || true
    local live
    live="$(live_release || true)"
    echo "[intranet-deploy] Deploying $NEW_RELEASE failed at line $line. Live: ${live:-nothing yet}." >&2
    exit 1
}

# deploy <tag> [latest]: "latest" says it's the newest release, so this script and the units may be updated from it.
deploy() {
    local tag="$1" is_latest="${2:-}" live
    live="$(live_release)"

    [ -r "$SHARED/.env" ] || fail "$SHARED/.env is missing. Set up the server as in the README first."
    [[ "$tag" =~ ^[A-Za-z0-9._-]+$ ]] || fail "'$tag' doesn't look like a release tag."
    if [ "$tag" = "$live" ]; then
        log "$tag is already live. To pick up a change to .env, use Admin → System → Clear and rebuild caches."
        return 0
    fi
    if [ "$is_latest" = "latest" ]; then update_self "$tag"; fi

    trap 'on_error $LINENO' ERR
    start_deployment "$tag"

    log "Deploying $tag (live: ${live:-nothing yet})."
    NEW_RELEASE="$tag"
    local dir="$RELEASES/$tag"
    rm -rf "$dir"  # A left-over copy, e.g. from before a rollback. Never the live one (checked above).
    mkdir -p "$dir"

    # The tag's files from GitHub. They include public/build, so no Node is needed here.
    curl -fsSL --max-time 300 "https://github.com/$GITHUB_REPO/archive/refs/tags/$tag.tar.gz" \
        | tar -xz -C "$dir" --strip-components=1

    # Uploads, logs and sessions live in shared/, so they survive every release.
    rm -rf "$dir/storage" "$dir/.env"
    ln -s "$SHARED/storage" "$dir/storage"
    ln -s "$SHARED/.env" "$dir/.env"
    ln -s "../storage/app/public" "$dir/public/storage"

    # --no-scripts: Laravel's own scripts run below as the web server's user, so nothing the app writes
    # (a log line, a cache file) ends up owned by root where the site can't change it.
    log "Installing PHP packages."
    local composer_path
    composer_path="$(command -v "$COMPOSER")" || { log "Composer ($COMPOSER) wasn't found."; false; }
    (cd "$dir" && COMPOSER_ALLOW_SUPERUSER=1 "$PHP" "$composer_path" install --no-dev --optimize-autoloader --no-interaction --no-progress --no-scripts)

    # Laravel writes its caches here, so the web server's user must own it.
    if [ -n "$WEB_USER" ]; then chown -R "$WEB_USER" "$dir/bootstrap/cache"; fi
    if command -v restorecon > /dev/null 2>&1; then restorecon -R "$dir" > /dev/null 2>&1 || true; fi
    (cd "$dir" && as_web_user "$PHP" artisan package:discover)

    log "Migrating the database."
    (cd "$dir" && as_web_user "$PHP" artisan migrate --force --no-interaction)

    log "Caching config, routes, views and events."
    (cd "$dir" && as_web_user "$PHP" artisan optimize)

    log "Switching to $tag."
    SWITCHED_FROM="$live"
    point_current_at "$tag"
    reload_php

    # Not on the very first deploy: there's nothing to switch back to, and the web server may not be set up yet.
    if [ -n "$HEALTH_URL" ] && [ -n "$live" ]; then
        sleep 2
        curl -fsS --max-time 15 -o /dev/null "$HEALTH_URL" || { log "$HEALTH_URL didn't respond with success."; false; }
    fi
    SWITCHED_FROM=""
    trap - ERR

    deployment_status success "Deployed $tag"
    rm -f "$FAILED_RELEASE_FILE" "$LAST_ALERT_FILE"
    clean_up_old_releases
    if [ "$is_latest" = "latest" ]; then update_units "$dir"; fi
    log "$tag is live."
    if [ "$NOTIFY_ON_SUCCESS" = "yes" ]; then
        notify "Intranet $tag is live on $(hostname -s)" "Previously: ${live:-nothing}" || true
    fi
}

# Release folders by version, oldest first (v1.2.10 after v1.2.9).
releases_by_version() {
    ls -1 "$RELEASES" 2> /dev/null | sort -V
}

clean_up_old_releases() {
    local live total name index=0
    live="$(live_release)"
    total="$(releases_by_version | wc -l | tr -d ' ')"
    # Keep the newest few for rollback, and the live one whatever its version.
    for name in $(releases_by_version); do
        index=$((index + 1))
        if [ $((total - index)) -ge "$KEEP_RELEASES" ] && [ "$name" != "$live" ]; then
            log "Removing old release $name."
            rm -rf "${RELEASES:?}/$name"
        fi
    done
}

rollback() {
    local live previous="" name
    live="$(live_release)"
    [ -n "$live" ] || fail "Nothing is live, so there's nothing to roll back from."

    # The newest release on disk that's older than the live one.
    for name in $(releases_by_version); do
        if [ "$name" = "$live" ]; then break; fi
        previous="$name"
    done
    [ -n "$previous" ] || fail "There's no earlier release on disk to roll back to."

    log "Rolling back from $live to $previous. Database migrations aren't undone."
    start_deployment "$previous"
    point_current_at "$previous"
    reload_php
    deployment_status success "Rolled back to $previous"
    log "$previous is live. The timer will deploy the latest release again in a few minutes unless you stop it:"
    log "  systemctl stop intranet-deploy.timer"
}

status() {
    echo "Live: $(live_release || true)"
    echo "On disk:"
    releases_by_version | sed 's/^/  /'
}

latest_release() {
    local tag
    tag="$(github GET /releases/latest | json_field tag_name)" || fail "Couldn't read the latest release from GitHub."
    [ -n "$tag" ] || fail "GitHub has no releases for $GITHUB_REPO yet."
    echo "$tag"
}

main() {
    # These two don't deploy, so they don't wait for the lock.
    case "${1:-}" in
        notify-failure) notify_failure; exit 0 ;;
        test-alert)
            notify "Test alert from intranet-deploy on $(hostname -s)" "If you can read this, deploy alerts work." \
                || fail "No alert was sent. Set NOTIFY_SLACK_WEBHOOK or NOTIFY_EMAIL in $CONFIG_FILE."
            log "Sent."
            exit 0
            ;;
    esac

    mkdir -p "$RELEASES"
    # One deploy at a time, whether from the timer or by hand.
    exec 9> "$DEPLOY_ROOT/.deploy.lock"
    if command -v flock > /dev/null 2>&1; then
        flock -n 9 || fail "Another deploy is running."
    fi

    case "${1:-latest}" in
        latest)
            local tag
            tag="$(latest_release)"
            if [ "$tag" = "$(live_release)" ]; then
                rm -f "$LAST_ALERT_FILE"  # GitHub answered and all's well, so the next failure is news.
                exit 0  # Already live: the timer's usual case, so say nothing.
            fi
            if [ -r "$FAILED_RELEASE_FILE" ] && [ "$(cat "$FAILED_RELEASE_FILE")" = "$tag" ]; then
                if [ -t 1 ]; then log "$tag failed last time, so it isn't retried automatically. To try again: intranet-deploy $tag"; fi
                exit 0
            fi
            deploy "$tag" latest
            ;;
        rollback) rollback ;;
        status) status ;;
        -h | --help | help) sed -n '3,17p' "$0" | sed 's/^# \{0,1\}//' ;;
        *)
            if [ -n "${INTRANET_DEPLOY_LATEST-}" ] || [ "$1" = "$(latest_release 2> /dev/null || true)" ]; then
                deploy "$1" latest
            else
                deploy "$1"
            fi
            ;;
    esac
}

main "$@"
