#!/usr/bin/env bash
# Check that a version, such as 0.1.0, matches the plugin header, the readme's
# stable tag and a changelog entry before it is released.

set -euo pipefail

VERSION="${1:?usage: bin/check-release.sh <version>}"
cd "$(dirname "${BASH_SOURCE[0]}")/.."

HEADER="$(sed -n 's/^ \* Version:[[:space:]]*//p' agile-custom-tables.php)"
STABLE="$(sed -n 's/^Stable tag:[[:space:]]*//p' readme.txt)"

if [ "$HEADER" != "$VERSION" ]; then
	echo "error: the plugin header says $HEADER, not $VERSION" >&2
	exit 1
fi
if [ "$STABLE" != "$VERSION" ]; then
	echo "error: the stable tag in readme.txt says $STABLE, not $VERSION" >&2
	exit 1
fi
if ! grep -qxF "= $VERSION =" readme.txt; then
	echo "error: readme.txt has no changelog entry for $VERSION" >&2
	exit 1
fi
