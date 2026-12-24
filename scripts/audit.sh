#!/usr/bin/env bash
# Audit the runtime dependencies composer.json allows for published security advisories, twice:
# the newest versions, and the lowest. A fresh install picks fixed releases, so only the second
# run notices that the declared range still lets an integrator keep a vulnerable one. Nothing in
# the checkout changes. Usage: scripts/audit.sh [path to composer.json]
set -euo pipefail
manifest=$(realpath "${1:-$(dirname "$0")/../composer.json}")
work=$(mktemp -d "${TMPDIR:-/tmp}/octoreview-audit.XXXXXX")
trap 'rm -rf "$work"' EXIT
cp "$manifest" "$work/composer.json"
cd "$work"
# Composer 2.9 refuses to resolve to a vulnerable version, which would hide the very floor this
# checks; older versions ignore the variable.
export COMPOSER_NO_SECURITY_BLOCKING=1
status=0
for versions in newest lowest; do
  flags=(); [ "$versions" = lowest ] && flags=(--prefer-lowest)
  composer update --no-install --no-interaction --no-progress --quiet "${flags[@]}"
  echo "audit: $versions allowed versions"
  composer audit --locked --no-dev --abandoned=report || status=1
done
[ "$status" -eq 0 ] || echo "audit: raise the affected constraint in composer.json to a fixed release" >&2
exit "$status"
