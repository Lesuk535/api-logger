#!/bin/sh
set -e

# --- Dev: run as the host user (Sail-style), so bind-mounted files are NOT root-owned. ---
# Triggered only when started as root AND APP_UID is provided (compose.override, dev only).
# Prod runs as www-data with no APP_UID, so this whole block is skipped.
if [ "$(id -u)" = '0' ] && [ -n "${APP_UID}" ]; then
	: "${APP_GID:=$APP_UID}"

	# Align the in-container "nonroot" user with the host UID/GID (no rebuild needed).
	if [ "$(id -u nonroot 2>/dev/null)" != "$APP_UID" ] || [ "$(id -g nonroot 2>/dev/null)" != "$APP_GID" ]; then
		groupmod -o -g "$APP_GID" nonroot 2>/dev/null || true
		usermod -o -u "$APP_UID" -g "$APP_GID" nonroot 2>/dev/null || true
	fi

	# The remapped user needs a writable HOME, otherwise tools (composer, etc.) try to
	# write caches into /root and fail. Point HOME at the nonroot user's home and own it.
	home="$(getent passwd nonroot | cut -d: -f6)"
	[ -n "$home" ] || home=/home/nonroot

	# Make runtime dirs writable by that user. Shallow for one-off commands;
	# full recursive only when booting the server (which owns var/cache + Caddy data).
	chown "$APP_UID:$APP_GID" /app/var "$home" 2>/dev/null || true
	if [ "$1" = 'frankenphp' ]; then
		chown -R "$APP_UID:$APP_GID" /app/var /data /config 2>/dev/null || true
	fi

	# Drop privileges and re-exec this same entrypoint as the host user.
	# FrankenPHP keeps cap_net_bind_service (file capability), so it still binds 80/443.
	export HOME="$home"
	exec setpriv --reuid="$APP_UID" --regid="$APP_GID" --init-groups "$0" "$@"
fi

# --- Project bootstrap: only on server start (not on every one-off console command). ---
if [ "$1" = 'frankenphp' ]; then

	if [ -z "$(ls -A 'vendor/' 2>/dev/null)" ]; then
		composer install --prefer-dist --no-progress --no-interaction
	fi

	# Display information about the current project
	# Or about an error in project initialization
	php bin/console -V

	# JWT signing keys are not committed (config/jwt/*.pem is gitignored): create them once.
	php bin/console lexik:jwt:generate-keypair --skip-if-exists

	if grep -q ^DATABASE_URL= .env; then
		echo 'Waiting for database to be ready...'
		ATTEMPTS_LEFT_TO_REACH_DATABASE=60
		until [ $ATTEMPTS_LEFT_TO_REACH_DATABASE -eq 0 ] || DATABASE_ERROR=$(php bin/console dbal:run-sql -q "SELECT 1" 2>&1); do
			if [ $? -eq 255 ]; then
				# If the Doctrine command exits with 255, an unrecoverable error occurred
				ATTEMPTS_LEFT_TO_REACH_DATABASE=0
				break
			fi
			sleep 1
			ATTEMPTS_LEFT_TO_REACH_DATABASE=$((ATTEMPTS_LEFT_TO_REACH_DATABASE - 1))
			echo "Still waiting for database to be ready... Or maybe the database is not reachable. $ATTEMPTS_LEFT_TO_REACH_DATABASE attempts left."
		done

		if [ $ATTEMPTS_LEFT_TO_REACH_DATABASE -eq 0 ]; then
			echo 'The database is not up or not reachable:'
			echo "$DATABASE_ERROR"
			exit 1
		else
			echo 'The database is now ready and reachable'
		fi

		# Migrations live inside the modules; doctrine_migrations knows every path (each bundle
		# registers its own), so just run them — --allow-no-migration keeps an empty set quiet.
		php bin/console doctrine:migrations:migrate --no-interaction --all-or-nothing --allow-no-migration

		# First user from API_LOGGER_ADMIN_* — a no-op once any user exists.
		php bin/console api-logger:user:bootstrap
	fi

	echo 'PHP app ready!'
fi

exec docker-php-entrypoint "$@"
