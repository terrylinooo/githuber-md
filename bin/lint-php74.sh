#!/bin/sh
# php -l on every PHP file of the release zip's tree (the plugin and its
# runtime Composer packages), run by `make lint.php74` in the PHP 7.4 image
# (docs/architecture.md P5 item 7).
#
# Usage: sh bin/lint-php74.sh dist/wp-githuber-md

tree="${1:?tree required}"
php -v | head -n 1

status=0
count=0
for file in $(find "$tree" -name '*.php'); do
	count=$((count + 1))
	if ! php -l "$file" > /dev/null 2>&1; then
		php -l "$file"
		status=1
	fi
done

echo "lint.php74: ${count} files checked"
exit "$status"
