#!/usr/bin/env bash
# Install only the supplier-image queue, preserving all other user cron jobs.
set -euo pipefail

project_root="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
php_binary="$(command -v php8.4)"
flock_binary="$(command -v flock)"
private_dir="$project_root/drupal/private"

# These paths become part of a crontab command. Refuse shell/cron metacharacters.
for path in "$project_root" "$php_binary" "$flock_binary"; do
  if [[ "$path" =~ [^a-zA-Z0-9_./-] ]]; then
    printf 'Unsupported path in cron command.\n' >&2
    exit 1
  fi
done
test -f "$project_root/drupal/vendor/drush/drush/drush.php"
test -d "$private_dir"
test -w "$private_dir"

umask 077
work="$(mktemp -d "$private_dir/media-cron.XXXXXX")"
trap 'rm -f -- "$work/current" "$work/next" "$work/error"; rmdir -- "$work"' EXIT
if ! LC_ALL=C crontab -l > "$work/current" 2> "$work/error"; then
  if ! grep -q '^no crontab for ' "$work/error"; then
    printf 'Cannot read existing crontab; no changes made.\n' >&2
    exit 1
  fi
fi
cp -- "$work/current" "$private_dir/crontab-before-media-$(date +%Y%m%d-%H%M%S).txt"
awk '!/# TAVARIVA_SUPPLIER_MEDIA$/' "$work/current" > "$work/next"
printf '* * * * * cd %s/drupal && %s -n %s/supplier-media-worker.lock %s -d memory_limit=512M vendor/drush/drush/drush.php --uri=https://tavariva.pl queue:run tv_supplier_media --time-limit=45 --lease-time=360 >/dev/null 2>&1 # TAVARIVA_SUPPLIER_MEDIA\n' "$project_root" "$flock_binary" "$private_dir" "$php_binary" >> "$work/next"
crontab "$work/next"
printf 'Supplier images: every minute, one worker at a time, 45-second processing window.\n'
