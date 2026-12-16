#!/bin/bash
# Azure App Service (Linux, PHP + nginx) startup command:
#   bash /home/site/wwwroot/startup.sh
#
# The container resets /etc/nginx/sites-available/default on every restart, so this
# points nginx at Laravel's public/ folder and sends unknown paths to index.php.
# Safe to run any number of times. Log: /home/LogFiles/startup.log

CONF="${NGINX_CONF:-/etc/nginx/sites-available/default}"
APP="${APP_ROOT:-/home/site/wwwroot}"
LOG="${STARTUP_LOG:-/home/LogFiles/startup.log}"
TRY_FILES='try_files $uri $uri/ /index.php?$query_string;'

mkdir -p "$(dirname "$LOG")"
log() { echo "$(date -u '+%Y-%m-%d %H:%M:%S') $*" | tee -a "$LOG"; }

# Zip deploys don't delete old files, so a route/config/view cache from an earlier
# release can survive and serve stale routes. Clear them on every start (and so on
# every deploy). Laravel then runs uncached until someone runs optimize again.
if [ -f "$APP/artisan" ]; then
    if (cd "$APP" && php artisan optimize:clear) >>"$LOG" 2>&1; then
        log "laravel caches cleared"
    else
        log "WARNING: php artisan optimize:clear failed; see above"
    fi
fi

log "startup.sh: configuring $CONF"

if [ ! -f "$CONF" ]; then
    log "ERROR: $CONF not found; nginx not configured"
    exit 0
fi

# One pass, written to a temp file and copied back:
#  - serve from public/ (only the exact wwwroot root, so a second run is a no-op)
#  - drop hostingstart.html from index lines
#  - drop any try_files we added before, then add exactly one after each index line
TMP="$(mktemp)"
awk -v app="$APP" -v tf="$TRY_FILES" '
    index($0, tf) { next }
    {
        gsub("root " app ";", "root " app "/public;")
        sub(/ hostingstart\.html;/, ";")
        print
        if ($0 ~ /^[ \t]*index[ \t]+index\.php index\.html index\.htm;/) {
            match($0, /^[ \t]*/)
            print substr($0, 1, RLENGTH) "    " tf
        }
    }
' "$CONF" > "$TMP" && cat "$TMP" > "$CONF"
rm -f "$TMP"

grep -nE 'root |index |try_files' "$CONF" | sed 's/^/    /' | tee -a "$LOG"

# Fix storage permissions
chmod -R 775 "$APP/storage" "$APP/bootstrap/cache" 2>/dev/null

# Only reload if the config is valid; a bad reload leaves nginx on the old config.
if nginx -t >>"$LOG" 2>&1; then
    nginx -s reload >>"$LOG" 2>&1 && log "nginx reloaded" || log "nginx not running yet; it will start with this config"
else
    log "ERROR: nginx config test failed; see above. Not reloading."
fi
