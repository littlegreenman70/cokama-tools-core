#!/usr/bin/env bash
# Reference template for the core library strings. Consumers merge these via vendor-prefixed.
set -euo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "${ROOT}"
mkdir -p languages
wp i18n make-pot . languages/cokama-tools-core.pot --domain=cokama-tools-core --include=src --exclude=vendor,examples,tests,bin,assets
