#!/bin/sh
# Multisite smoke test (docs/architecture.md P5 item 8), run by
# `make test.multisite` from the repository root.
#
# A throwaway subdirectory network at http://localhost (own Compose project
# and volumes) on 127.0.0.1:80: WordPress multisite refuses a port in its
# URL, so this site takes port 80 (MS_PORT=80; the dev site stays on 8000).
# The release zip is installed and activated network-wide, a second site
# lives at /two/. After the @multisite spec, debug.log is checked and the
# plugin is uninstalled with "Clear all settings" on the main site only; the
# options and post meta of both sites are printed before and after.
#
# Usage: sh docker/throwaway/multisite.sh <zip version> <port>

set -u

VERSION="${1:?version required}"
PORT="${2:-80}"
SITE="docker compose -f docker/throwaway/compose.yml -p githuber-md-ms"
export SITE_PORT="$PORT"

wp() {
	$SITE run --rm -q cli wp --url=localhost "$@"
}

report() {
	for url in localhost localhost/two/; do
		$SITE run --rm -q cli wp --url="$url" eval '
			global $wpdb;
			$options = array();
			foreach ( array( "githuber_markdown", "githuber_modules", "githuber_extensions", "githuber_preferences" ) as $name ) {
				$options[] = $name . "=" . ( false === get_option( $name ) ? "absent" : "present" );
			}
			$meta = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key LIKE \"%githuber%\"" );
			echo "  " . home_url( "/" ) . ": " . implode( ", ", $options ) . "; plugin post meta rows " . $meta . "\n";
		'
	done
}

$SITE down -v --remove-orphans > /dev/null 2>&1
$SITE up -d --wait wordpress || exit 1

status=0

wp core multisite-install --title="Githuber MD network" --admin_user=admin --admin_password=admin --admin_email=admin@example.org --skip-email --skip-config || status=1

if [ "$status" -eq 0 ]; then
	# The constants and rewrite rules that `--skip-config` leaves to us.
	$SITE exec -T wordpress php -r '
		$c = file_get_contents( "wp-config.php" );
		if ( false === strpos( $c, "MULTISITE" ) ) {
			$add = "define( \x27MULTISITE\x27, true );\ndefine( \x27SUBDOMAIN_INSTALL\x27, false );\ndefine( \x27DOMAIN_CURRENT_SITE\x27, \x27localhost\x27 );\ndefine( \x27PATH_CURRENT_SITE\x27, \x27/\x27 );\ndefine( \x27SITE_ID_CURRENT_SITE\x27, 1 );\ndefine( \x27BLOG_ID_CURRENT_SITE\x27, 1 );\n";
			$c = preg_replace( "/(\/\* That.s all, stop editing)/", $add . "$1", $c, 1 );
			file_put_contents( "wp-config.php", $c );
		}
		file_put_contents( ".htaccess", implode( "\n", array(
			"RewriteEngine On",
			"RewriteBase /",
			"RewriteRule ^index\\.php$ - [L]",
			"RewriteRule ^([_0-9a-zA-Z-]+/)?wp-admin$ $1wp-admin/ [R=301,L]",
			"RewriteCond %{REQUEST_FILENAME} -f [OR]",
			"RewriteCond %{REQUEST_FILENAME} -d",
			"RewriteRule ^ - [L]",
			"RewriteRule ^([_0-9a-zA-Z-]+/)?(wp-(content|admin|includes).*) $2 [L]",
			"RewriteRule ^([_0-9a-zA-Z-]+/)?(.*\\.php)$ $2 [L]",
			"RewriteRule . index.php [L]",
		) ) . "\n" );
	' || status=1
fi

[ "$status" -eq 0 ] && wp site create --slug=two --title="Site two" || status=1
[ "$status" -eq 0 ] && wp eval-file /prepare.php || status=1
[ "$status" -eq 0 ] && wp plugin install "/dist/wp-githuber-md-${VERSION}.zip" || status=1
[ "$status" -eq 0 ] && wp plugin activate wp-githuber-md --network || status=1
# Network activation stores no options on /two/; the plugin's defaults apply
# there until its settings are saved. Turn image paste and Prism on.
[ "$status" -eq 0 ] && $SITE run --rm -q cli wp --url=localhost/two/ eval '$m = (array) get_option( "githuber_modules", array() ); $m["support_image_paste"] = "yes"; $m["support_prism"] = "yes"; update_option( "githuber_modules", $m );' || status=1

if [ "$status" -eq 0 ]; then
	docker compose run --rm -q playwright env WP_BASE_URL=http://localhost \
		npx playwright test --grep @multisite --output test-results/multisite || status=1
fi

if [ "$status" -eq 0 ]; then
	echo "== debug.log lines about the plugin:"
	if $SITE exec -T wordpress sh -c 'test ! -f wp-content/debug.log || ! grep -i "wp-githuber-md" wp-content/debug.log'; then
		echo "(none)"
	else
		status=1
	fi
fi

if [ "$status" -eq 0 ]; then
	echo "== Uninstall with clear_all_settings = yes on the main site only"
	wp eval '$p = (array) get_option( "githuber_preferences", array() ); $p["clear_all_settings"] = "yes"; update_option( "githuber_preferences", $p );' || status=1
	echo "-- before:"
	report
	wp plugin deactivate wp-githuber-md --network || status=1
	wp plugin uninstall wp-githuber-md || status=1
	echo "-- after:"
	report
fi

$SITE down -v --remove-orphans > /dev/null 2>&1
exit "$status"
