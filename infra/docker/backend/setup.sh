#!/bin/sh
# One-shot job: prepares the database, then exits. Safe to run on every start.
set -e

if [ "$APP_ENV" != "production" ]; then
    composer install --no-interaction --no-progress
    [ -e public/storage ] || ln -s ../storage/app/public public/storage
fi

php artisan migrate --force --no-interaction

admins=$(php artisan tinker --execute='echo "count=".DB::table("admins")->count();' | sed -n 's/.*count=\([0-9]*\).*/\1/p')

# The seeders delete existing rows, so they only ever run on an empty database.
if [ "$admins" = "0" ]; then
    if [ -z "$ADMIN_EMAIL" ] || [ -z "$ADMIN_PASSWORD" ]; then
        echo "ADMIN_EMAIL and ADMIN_PASSWORD are required for the first start." >&2
        exit 1
    fi

    php artisan db:seed --force --no-interaction

    # Replaces the seeded public default login (admin@example.com).
    php artisan tinker --execute='DB::table("admins")->where("id", 1)->update(["name" => getenv("ADMIN_NAME") ?: "Admin", "email" => getenv("ADMIN_EMAIL"), "password" => bcrypt(getenv("ADMIN_PASSWORD"))]);'
elif [ -z "$admins" ]; then
    echo "Could not read the admins table." >&2
    exit 1
fi

# Marks the app as installed. Without this file the first web request would send
# the admin name, e-mail and domain to updates.bagisto.com.
touch storage/installed

# The storage volume outlives the image, so drop caches made by older code.
php artisan view:clear
php artisan cache:clear
echo "Setup finished."
