#!/usr/bin/env bash
set -euo pipefail

VERSION="${1:-1.0.0}"
REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DIST_DIR="${REPO_ROOT}/dist"

mkdir -p "${DIST_DIR}"
rm -f "${DIST_DIR}/clubpulse-football.zip" "${DIST_DIR}/clubpulse-football-${VERSION}.zip"

(
  cd "${REPO_ROOT}"
  zip -r "${DIST_DIR}/clubpulse-football-${VERSION}.zip" clubpulse-football -x "*.DS_Store"
  cp "${DIST_DIR}/clubpulse-football-${VERSION}.zip" "${DIST_DIR}/clubpulse-football.zip"
)

echo "Built ${DIST_DIR}/clubpulse-football-${VERSION}.zip and ${DIST_DIR}/clubpulse-football.zip"
