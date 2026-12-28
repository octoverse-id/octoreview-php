.DEFAULT_GOAL := help
SHELL := /bin/bash

# `make check` is the fast gate: PHP and Composer only (no Docker, no network once dependencies are
# installed). `make release-check` is the full gate. CI runs the same targets.

# PHP_CS_FIXER_IGNORE_ENV lets php-cs-fixer run on a PHP newer than it declares support for.
export PHP_CS_FIXER_IGNORE_ENV := 1

help: ## List available targets
	@grep -E '^[a-zA-Z0-9_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  %-20s %s\n", $$1, $$2}'

vendor/autoload.php: composer.json
	@composer install --no-interaction --no-progress --quiet

install: vendor/autoload.php ## Install the Composer dependencies

validate: ## Validate composer.json
	@composer validate --strict --quiet && echo "composer.json OK"

cs: vendor/autoload.php ## Check the coding style (php-cs-fixer, PER-CS 2.0)
	@vendor/bin/php-cs-fixer fix --dry-run --diff

cs-fix: vendor/autoload.php ## Apply the coding style
	@vendor/bin/php-cs-fixer fix

stan: vendor/autoload.php ## Static analysis (PHPStan level 8)
	@vendor/bin/phpstan analyse --no-progress --memory-limit=512M

test: vendor/autoload.php ## Run the unit tests (offline)
	@vendor/bin/phpunit --exclude-group contract

contract: vendor/autoload.php ## Run the offline contract gate against testdata/contract (server docs/spec.md section 18)
	@vendor/bin/phpunit --group contract

vendor-contract: ## Refresh testdata/contract from the server (SERVER=<ref or checkout path>, default main; network)
	@./scripts/vendor-contract.sh $(or $(SERVER),main)

# The server image CI's integration job runs against (docs/versioning.md): the latest server
# release (release tags never move), or a published sha-<commit> of the server's main
# branch between releases. The weekly contract-drift workflow runs against :edge.
SERVER_IMAGE ?= ghcr.io/octoverse-id/octoreview:1.3.0

integration: vendor/autoload.php ## Run the quickstart and the integration suite against SERVER_IMAGE, with local and S3 media (needs Docker)
	@./scripts/integration.sh $(SERVER_IMAGE) local
	@./scripts/integration.sh $(SERVER_IMAGE) s3

fixtures: vendor/autoload.php ## Like integration, and refresh testdata/fixtures from the real server (needs Docker)
	@WRITE_FIXTURES=1 ./scripts/integration.sh $(SERVER_IMAGE) local

llms-check: ## Fail when llms.txt links a missing local path (and prove the check can fail)
	@./scripts/check-llms-txt.sh
	@./scripts/check-llms-txt-test.sh

audit: ## Fail when composer.json allows a runtime dependency with a security advisory (needs network)
	@./scripts/audit.sh

version-check: ## Fail unless src/Version.php and a CHANGELOG heading name one releasable version (a release PR's gate)
	@./scripts/version-check.sh

release-tooling-check: ## Prove the release scripts (version-check, check-release-merge, release-notes) pass and fail as documented
	@./scripts/release-tooling-test.sh

actionlint: ## Lint GitHub Actions workflows (needs actionlint on PATH)
	@actionlint -color

placeholder-check: ## Fail while any bootstrap CI placeholder job remains
	@if grep -rn 'octoreview:placeholder' .github/workflows; then \
		echo "placeholder-check: bootstrap placeholder jobs remain; replace them before a release" >&2; exit 1; \
	fi; echo "placeholder-check OK"

check: validate cs stan test contract llms-check release-tooling-check ## Fast gate (PHP and Composer only)

release-check: check integration placeholder-check ## Full pre-release gate (needs Docker; fails while placeholders remain)

export-rulesets: ## Export the live rulesets into .github/rulesets/ (needs gh with repo admin)
	@./scripts/export-rulesets.sh

.PHONY: help install validate cs cs-fix stan test contract vendor-contract integration fixtures llms-check audit version-check release-tooling-check actionlint placeholder-check check release-check export-rulesets
