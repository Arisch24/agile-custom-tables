#!/bin/sh
# Zed PHP formatter: reads the buffer on stdin, prints it fixed by phpcbf (run in DDEV).
# Usage: zed-phpcbf.sh <file path>. phpcbf exits 1 or 2 when it changed something and then
# prints the file; on 0 (no change, or path excluded) it prints a report, so echo the input back.
tmp=$(mktemp) && out=$(mktemp) || exit 1
trap 'rm -f "$tmp" "$out"' EXIT
cat > "$tmp"
ddev exec -d /var/www/html/wp-content/plugins/agile-custom-tables vendor/bin/phpcbf -q --stdin-path="$1" - < "$tmp" > "$out" 2>/dev/null
case $? in
	1 | 2) cat "$out" ;;
	*) cat "$tmp" ;;
esac
