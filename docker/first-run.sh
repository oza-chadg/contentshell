#!/bin/bash
# First-run bootstrap for the Docker deployment. Runs as the web
# container's command: starts Apache immediately, and in the background
# (once) downloads a small set of starter content modules and hides the
# module tiles whose companion services cannot run in this deployment.
# State marker lives next to the admin database so it survives container
# recreation but not a fresh clone.

MARKER=/var/www/html/admin/.docker-first-run-done

# the /kiwix reverse proxy (apache-kiwix.conf) needs mod_proxy, and the
# dev cache policy (apache-dev-cache.conf) needs mod_headers; enable on
# every start — a2enmod is idempotent and cheap
a2enmod -q proxy proxy_http headers

if [ ! -f "$MARKER" ]; then
(
    # wait until Apache serves the app (this creates admin.sqlite)
    until curl -fsS -o /dev/null http://127.0.0.1/index.php; do
        sleep 2
    done

    # hide tiles for services that don't exist in this deployment
    php /var/www/html/docker/hide-unavailable-modules.php

    touch "$MARKER"
    echo "first-run: setup complete"
) &
fi

exec apache2-foreground
