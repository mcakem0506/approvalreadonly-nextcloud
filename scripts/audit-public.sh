#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
if [ -d node_modules ]; then echo 'node_modules found; do not publish it' >&2; exit 1; fi
if [ "$(wc -c < LICENSE)" -lt 25000 ]; then echo 'Full AGPLv3 license missing: run scripts/prepare-public.sh before publication' >&2; exit 1; fi
if grep -RniE '(cloud\.soul-story\.ru|192\.168\.|NEXTCLOUD_ADMIN_PASSWORD|BEGIN (RSA |EC |OPENSSH )?PRIVATE KEY|secret_key|API[_-]?TOKEN)' --include='*.php' --include='*.js' --include='*.md' --exclude-dir=node_modules .; then
 echo 'Potential sensitive patterns found; inspect before publishing.' >&2; exit 1
fi
printf 'Basic publication checks passed. Manual security review still required.\n'
