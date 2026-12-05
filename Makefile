# WP Githuber MD — local development.
#
# Everything runs in Docker; nothing but Docker and Make is needed on the host.
# Run `make help` for the list of targets.

WP_PORT ?= 8000
PROFILE ?= all-features
E2E_BLOCK_THEME ?= twentytwentyfive

export WP_PORT
export UID := $(shell id -u)
export GID := $(shell id -g)

COMPOSE := docker compose
PHP     := $(COMPOSE) run --rm -q php
NODE    := $(COMPOSE) run --rm -q node
WP      := $(COMPOSE) run --rm -q cli wp
PW      := $(COMPOSE) run --rm -q playwright

PLUGIN_DIR := wp-content/plugins/wp-githuber-md

.DEFAULT_GOAL := help

.PHONY: help
help: ## Show this help.
	@grep -hE '^[a-zA-Z0-9_.-]+:.*?## ' $(MAKEFILE_LIST) | \
		awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-22s\033[0m %s\n", $$1, $$2}'

##@ Environment

.PHONY: setup
setup: build up install assets wp.install ## First run: build images, start containers, install dependencies, build assets, install WordPress.

.PHONY: build
build: ## Build the tools images (PHP 8.3, and PHP 7.4 for the minimum-version tests) with your user ID, so generated files stay yours.
	$(COMPOSE) build php php74

.PHONY: up
up: ## Start WordPress and the database (http://localhost:$(WP_PORT)).
	$(COMPOSE) up -d --wait db wordpress

.PHONY: down
down: ## Stop all containers.
	$(COMPOSE) down

.PHONY: reset
reset: ## Stop containers and delete all data (database, WordPress files).
	$(COMPOSE) down -v --remove-orphans

.PHONY: logs
logs: ## Follow WordPress and database logs.
	$(COMPOSE) logs -f db wordpress

.PHONY: install
install: ## Install Composer and npm dependencies, and write vendor-prefixed/ (Strauss, then bin/patch-vendor.php).
	$(PHP) composer install --no-interaction
	$(PHP) strauss --silent
	$(PHP) php bin/patch-vendor.php
	$(NODE) npm ci --no-fund --no-audit

.PHONY: assets
assets: ## Build the front-end loader, the editor and their chunks into build/ (Vite, one build per entry).
	$(NODE) npm run build

.PHONY: assets.watch
assets.watch: ## Rebuild build/ on every change.
	$(NODE) npm run build:watch

.PHONY: shell
shell: ## Open a shell in the tools container.
	$(COMPOSE) run --rm php bash

.PHONY: shell.db
shell.db: ## Open a MariaDB shell on the site database.
	$(COMPOSE) exec db mariadb -u wp_user -pwp_pass wordpress

##@ WordPress

.PHONY: wp.install
wp.install: up ## Install WordPress (admin / admin), activate the plugin, apply PROFILE.
	@$(WP) core is-installed 2>/dev/null || $(WP) core install \
		--url="http://localhost:$(WP_PORT)" \
		--title="WP Githuber MD Dev" \
		--admin_user=admin \
		--admin_password=admin \
		--admin_email=admin@example.com \
		--skip-email
	$(WP) option update siteurl "http://localhost:$(WP_PORT)"
	$(WP) option update home "http://localhost:$(WP_PORT)"
	$(WP) rewrite structure '/%postname%/' --hard
	$(WP) plugin activate wp-githuber-md
	$(MAKE) --no-print-directory wp.profile

.PHONY: wp.profile
wp.profile: ## Apply a settings profile from tests/golden/profiles.php (PROFILE=all-features).
	$(WP) eval-file $(PLUGIN_DIR)/bin/apply-profile.php $(PROFILE)

.PHONY: wp
wp: ## Run WP-CLI, e.g. make wp ARGS="plugin list".
	$(WP) $(ARGS)

.PHONY: i18n
i18n: ## Rebuild languages/wp-githuber-md.pot (PHP and resources/js) and the editor's JSON translations.
# make-pot runs as your user, so the files it writes stay yours.
	$(COMPOSE) run --rm -q --user $(UID):$(GID) -e HOME=/tmp cli wp i18n make-pot $(PLUGIN_DIR) $(PLUGIN_DIR)/languages/wp-githuber-md.pot --slug=wp-githuber-md --domain=wp-githuber-md --exclude=vendor,vendor-prefixed,node_modules,build,dist,assets,tests,docs,docker,test-results,playwright-report,bin,scratchpad --skip-audit
	$(NODE) node bin/build-js-translations.mjs

.PHONY: i18n.check
i18n.check: ## Check that `make i18n` reproduces the committed POT and JSON files (POT-Creation-Date ignored); the tree is left as it was.
	@mkdir -p build/i18n-check
	@cp languages/wp-githuber-md.pot languages/*-githuber-md-editor.json languages/*-githuber-md-admin.json build/i18n-check/
	@$(MAKE) --no-print-directory i18n > build/i18n-check/.log 2>&1 || { cat build/i18n-check/.log; exit 1; }
	$(NODE) node bin/check-i18n.mjs build/i18n-check

##@ Release

VERSION := $(shell sed -nE 's/^[[:space:]]*\*[[:space:]]*Version:[[:space:]]*([^[:space:]]+).*/\1/p' githuber-md.php)
DIST_ZIP := dist/wp-githuber-md-$(VERSION).zip

.PHONY: dist
dist: assets ## Build dist/wp-githuber-md-<version>.zip (runtime Composer packages only) and check its contents.
	$(PHP) php bin/build-dist.php
	$(PHP) php bin/check-dist.php $(DIST_ZIP)

.PHONY: lint.php74
lint.php74: dist ## php -l on every PHP file of the release zip's tree (plugin and runtime packages) on PHP 7.4.
	$(COMPOSE) run --rm -q php74 sh bin/lint-php74.sh dist/wp-githuber-md

.PHONY: dist.check
dist.check: ## Check the contents of an existing dist zip.
	$(PHP) php bin/check-dist.php $(DIST_ZIP)

# Throwaway sites (docker/throwaway/compose.yml): own project, own volumes.
THROWAWAY = docker compose -f docker/throwaway/compose.yml
DIST_PORT ?= 8100
DIST_PROJECT := githuber-md-dist
DIST_SITE = $(THROWAWAY) -p $(DIST_PROJECT)
DIST_WP = $(DIST_SITE) run --rm -q cli wp

.PHONY: test.dist
test.dist: dist ## Install the release zip on a clean WordPress (throwaway Compose project) and run the @dist smoke test.
	-@$(DIST_SITE) down -v --remove-orphans >/dev/null 2>&1
	SITE_PORT=$(DIST_PORT) $(DIST_SITE) up -d --wait wordpress
	@status=0; \
	$(DIST_WP) core install --url=http://localhost:$(DIST_PORT) --title="Githuber MD dist" --admin_user=admin --admin_password=admin --admin_email=admin@example.org --skip-email && \
	$(DIST_WP) eval-file /prepare.php && \
	$(DIST_WP) plugin install /dist/wp-githuber-md-$(VERSION).zip --activate && \
	$(DIST_WP) plugin is-active wp-githuber-md && \
	$(PW) env WP_BASE_URL=http://localhost:$(DIST_PORT) E2E_SITE=dist npx playwright test --grep @dist --output test-results/dist || status=1; \
	if [ $$status -eq 0 ]; then \
		echo "== debug.log lines about the plugin:"; \
		if $(DIST_SITE) exec -T wordpress sh -c 'test ! -f wp-content/debug.log || ! grep -i "wp-githuber-md" wp-content/debug.log'; then echo "(none)"; else status=1; fi; \
	fi; \
	if [ $$status -eq 0 ]; then \
		$(DIST_WP) plugin deactivate wp-githuber-md && $(DIST_WP) plugin uninstall wp-githuber-md && \
		! $(DIST_WP) plugin is-installed wp-githuber-md || status=1; \
	fi; \
	$(DIST_SITE) down -v --remove-orphans >/dev/null 2>&1; \
	exit $$status

MS_PORT ?= 80

.PHONY: test.multisite
test.multisite: dist ## Install the release zip network-wide on a throwaway multisite and run the @multisite smoke test.
	sh docker/throwaway/multisite.sh $(VERSION) $(MS_PORT)

# The suite on the minimum WordPress: the
# lowest official 6.7 image (no PHP 7.4 tag exists for 6.7), the plugin from
# the dist staging copy, screenshot comparisons off (core styles differ).
MIN_WP_IMAGE ?= wordpress:6.7-php8.1-apache
MIN_CLI_IMAGE ?= wordpress:cli-php8.1
MIN_PORT ?= 8101
MIN_SITE = SITE_PORT=$(MIN_PORT) WP_IMAGE=$(MIN_WP_IMAGE) WP_CLI_IMAGE=$(MIN_CLI_IMAGE) PLUGIN_SOURCE=../../dist/wp-githuber-md PLUGIN_TARGET=/var/www/html/wp-content/plugins/wp-githuber-md $(THROWAWAY) -p githuber-md-min
MIN_WP = $(MIN_SITE) run --rm -q cli wp
MIN_PW = $(PW) env WP_BASE_URL=http://localhost:$(MIN_PORT) $(MIN_PW_ENV) npx playwright test --ignore-snapshots

.PHONY: e2e.min.classic
e2e.min.classic:
	$(MIN_PW) --grep "@frontend|@classic" --pass-with-no-tests --output test-results/min-classic $(ARGS)

.PHONY: test.e2e.min
test.e2e.min: dist ## Run the E2E suite (both themes) on WordPress 6.7 in a throwaway Compose project.
	-@$(MIN_SITE) down -v --remove-orphans >/dev/null 2>&1
	$(MIN_SITE) up -d --wait wordpress
	@status=0; \
	$(MIN_WP) core install --url=http://localhost:$(MIN_PORT) --title="WP Githuber MD Dev" --admin_user=admin --admin_password=admin --admin_email=admin@example.org --skip-email && \
	$(MIN_WP) core version --extra && \
	$(MIN_WP) eval 'echo "PHP " . PHP_VERSION . "\n";' && \
	$(MIN_WP) rewrite structure "/%postname%/" --hard && \
	$(MIN_WP) plugin activate wp-githuber-md && \
	$(MIN_WP) eval-file /repo/bin/apply-profile.php all-features && \
	$(MIN_WP) option patch update githuber_modules support_image_paste yes && \
	$(MIN_WP) eval-file /repo/bin/e2e-fixtures.php && \
	$(MIN_WP) theme activate $(E2E_BLOCK_THEME) || status=1; \
	if [ $$status -eq 0 ]; then \
		echo "== Block theme, WordPress 6.7"; \
		$(MIN_PW) --grep-invert "@classic|@dist|@multisite|@readme" --output test-results/min $(ARGS) || status=1; \
		$(MIN_WP) theme activate githuber-classic; \
		$(MIN_WP) eval-file /repo/bin/e2e-fixtures.php widgets; \
		echo "== Classic theme, WordPress 6.7"; \
		$(MAKE) --no-print-directory e2e.min.classic MIN_PW_ENV=E2E_THEME=classic || status=1; \
	fi; \
	$(MIN_SITE) down -v --remove-orphans >/dev/null 2>&1; \
	exit $$status

##@ Quality

.PHONY: lint
lint: ## Check PHP (WPCS) and JavaScript (ESLint) coding standards.
	$(PHP) vendor/bin/phpcs
	$(NODE) npx eslint .

.PHONY: lint.fix
lint.fix: ## Fix what the linters can fix automatically.
	-$(PHP) vendor/bin/phpcbf
	$(NODE) npx eslint --fix .

##@ Tests

.PHONY: test
test: test.php test.js ## Run PHP and JavaScript tests.

.PHONY: test.php
test.php: ## Run PHPUnit (golden + integration).
	$(PHP) vendor/bin/phpunit

# PHPUnit on PHP 7.4: COMPAT_WP=wp71
# runs the whole suite against the WordPress 7.1 test libraries with no skip;
# COMPAT_WP=wp67 runs it against WordPress 6.7, where the two asset suites
# and the core-difference cases of Golden_File::core_difference() skip.
COMPAT_WP ?= wp71

.PHONY: compat.install
compat.install: ## Install the tests-only Composer packages of the PHP 7.4 runs (tests/compat/wp71 and wp67).
	$(PHP) sh -c 'cd tests/compat/wp71 && composer install --no-interaction --no-progress'
	$(PHP) sh -c 'cd tests/compat/wp67 && composer install --no-interaction --no-progress'

.PHONY: test.php74
test.php74: ## Run PHPUnit on PHP 7.4 (COMPAT_WP=wp71, the default, or wp67).
	COMPAT_WP=$(COMPAT_WP) $(COMPOSE) run --rm -q php74 vendor/bin/phpunit

.PHONY: test.php.matrix
test.php.matrix: ## PHPUnit on PHP 7.4 with WordPress 7.1 (no skips) and with WordPress 6.7 (minimum).
	@status=0; \
	echo "== PHP 7.4, WordPress 7.1"; $(MAKE) --no-print-directory test.php74 COMPAT_WP=wp71 || status=1; \
	echo "== PHP 7.4, WordPress 6.7"; $(MAKE) --no-print-directory test.php74 COMPAT_WP=wp67 || status=1; \
	exit $$status

.PHONY: test.php84
test.php84: ## Run PHPUnit on PHP 8.4 (builds its image on first use).
	$(COMPOSE) build -q php84
	$(COMPOSE) run --rm -q php84 vendor/bin/phpunit

.PHONY: test.golden.update
test.golden.update: ## Rewrite golden snapshots. Only on code whose output is known to be right.
	rm -rf tests/golden/expected
	$(PHP) env GOLDEN_UPDATE=1 vendor/bin/phpunit --group golden

.PHONY: test.js
test.js: assets ## Run Vitest unit tests (builds first: the build budget test reads build/).
	$(NODE) npx vitest run

.PHONY: test.e2e
test.e2e: assets ## Run Playwright end-to-end tests: block theme, then the classic fixture theme.
	@$(MAKE) --no-print-directory e2e.run PW_FLAGS=

# The run turns image paste on, which the editor spec needs; the profile is
# applied again at the end.
.PHONY: e2e.run
e2e.run:
	$(MAKE) --no-print-directory wp.profile PROFILE=all-features
	$(WP) option patch update githuber_modules support_image_paste yes
	$(WP) eval-file $(PLUGIN_DIR)/bin/e2e-fixtures.php
	$(WP) theme activate $(E2E_BLOCK_THEME)
	@status=0; \
	echo "== Block theme"; \
	$(PW) npx playwright test $(PW_FLAGS) --grep-invert "@classic|@dist|@multisite|@readme" $(ARGS) || status=1; \
	$(WP) theme activate githuber-classic; \
	$(WP) eval-file $(PLUGIN_DIR)/bin/e2e-fixtures.php widgets; \
	echo "== Classic theme"; \
	$(PW) env E2E_THEME=classic npx playwright test $(PW_FLAGS) --grep "@frontend|@classic" --pass-with-no-tests $(ARGS) || status=1; \
	$(WP) theme activate $(E2E_BLOCK_THEME); \
	$(MAKE) --no-print-directory wp.profile PROFILE=all-features; \
	exit $$status

.PHONY: readme.screenshots
readme.screenshots: assets ## Take the README screenshots into assets/images/readme/ (tests/e2e/readme.spec.js).
	$(MAKE) --no-print-directory wp.profile PROFILE=all-features
	$(WP) option patch update githuber_modules support_image_paste yes
	$(WP) eval-file $(PLUGIN_DIR)/bin/e2e-fixtures.php
	$(WP) theme activate $(E2E_BLOCK_THEME)
	@status=0; \
	$(PW) npx playwright test --grep @readme $(ARGS) || status=1; \
	$(MAKE) --no-print-directory wp.profile PROFILE=all-features; \
	exit $$status

.PHONY: test.e2e.update
test.e2e.update: assets ## Update Playwright screenshot baselines (both themes).
	@$(MAKE) --no-print-directory e2e.run PW_FLAGS=--update-snapshots

.PHONY: test.all
test.all: lint test test.e2e ## Lint and run every test suite.
