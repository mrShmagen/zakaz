#!/usr/bin/env bash
set -euo pipefail
umask 077
ref="${1:?Commit SHA required}"
[[ "$ref" =~ ^[0-9a-f]{40}$ ]] || exit 1
priv="$HOME/private/zakaz"
pub="$HOME/www/adm.pivland.ru/zakaz"
test -f "$priv/app/bootstrap.php" && test -f "$priv/config.php" && test -f "$pub/index.php"
stage=$(mktemp -d "$HOME/private/zakaz-update.XXXXXX")
trap 'rm -rf "$stage"' EXIT
base="https://raw.githubusercontent.com/mrShmagen/zakaz/$ref/v2"
files=(app/orders.php app/import.php app/auto-import.php app/admin.php bin/import-inbox.php tests/run.php public/index.php public/import.php public/import-ui.js)
for f in "${files[@]}"; do
  mkdir -p "$stage/$(dirname "$f")"
  curl -fsSL --retry 2 "$base/$f" -o "$stage/$f"
  if [[ "$f" == *.php ]]; then php -l "$stage/$f"; fi
done
# Test in staging, including the actual 1C examples from the same commit.
for f in app/bootstrap.php app/forecast.php; do cp "$priv/$f" "$stage/$f"; done
mkdir -p "$stage/test-fixtures"
for f in o_brovar.xlsx o_mysaev.xlsx; do curl -fsSL --retry 2 "${base%/v2}/$f" -o "$stage/test-fixtures/$f"; done
php "$stage/tests/run.php"
backup=$(mktemp -d "$HOME/private/zakaz-backup.XXXXXX")
for f in "${files[@]}"; do
  if [[ "$f" == public/* ]]; then dest="$pub/${f#public/}"; else dest="$priv/$f"; fi
  mkdir -p "$backup/$(dirname "$f")"
  if [[ -f "$dest" ]]; then cp -p "$dest" "$backup/$f"; fi
  # atomic replacement in the same directory; public static assets readable by Apache
  install -m 0644 "$stage/$f" "$dest.new"
  mv -f "$dest.new" "$dest"
done
mkdir -p "$priv/inbox"
chmod 700 "$priv/inbox"
echo "Updated. Backup: $backup"
echo "Import-only cron: */5 * * * * $(command -v php) $priv/bin/import-inbox.php"
