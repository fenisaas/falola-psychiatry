#!/bin/sh
set -eu

media=/var/www/html/storage/app/private
if [ "${LARAVEL_STORAGE_PATH:-/var/www/html/storage}" != /var/www/html/storage ]; then
    printf '%s\n' 'Release failed before startup. Use the default Laravel storage path with the Easypanel volume.' >&2
    exit 1
fi
if ! mountpoint -q "$media"; then
    printf '%s\n' "Release failed before startup. Mount the persistent Easypanel volume at $media." >&2
    exit 1
fi

if ! chown www-data:www-data "$media" || ! chmod u+rwx "$media"; then
    printf '%s\n' 'Release failed before startup. The private media mount must be writable by www-data.' >&2
    exit 1
fi

if ! runuser -u www-data -- php artisan release:prepare --no-interaction --no-ansi; then
    printf '%s\n' 'Apache was held back. Correct the release failure and deploy again.' >&2
    exit 1
fi

exec docker-php-entrypoint "$@"
