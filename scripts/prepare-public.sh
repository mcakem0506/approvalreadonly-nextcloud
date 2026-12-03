#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
if ! command -v curl >/dev/null; then echo 'curl is required' >&2; exit 1; fi
curl -fsSL --connect-timeout 10 --max-time 60 https://www.gnu.org/licenses/agpl-3.0.txt -o LICENSE.full
if ! grep -q 'GNU AFFERO GENERAL PUBLIC LICENSE' LICENSE.full || [ "$(wc -c < LICENSE.full)" -lt 25000 ]; then
  echo 'Cannot verify complete AGPLv3 text, publication blocked' >&2; rm -f LICENSE.full; exit 1
fi
mv LICENSE.full LICENSE
printf 'AGPLv3 license text installed. Review files and then publish.\n'
