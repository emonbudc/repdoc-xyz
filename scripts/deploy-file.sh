#!/usr/bin/env bash
set -euo pipefail

# Deploy files to the hosting account.
#
# Transport history: until 2026-12-05 this used SFTP (sshpass) against the
# old cPanel server. After the move to bdix15 (FlyPanel) the SFTP endpoint no
# longer exists, so uploads now go over FTP/FTPS to the deploy@ FTP account
# whose home directory IS public_html — repo-relative paths map 1:1.
# The workflow still passes the connection through the SFTP_* env names
# (SFTP_HOST/SFTP_PORT/SFTP_USER/SFTP_PASS secrets now hold the FTP values),
# so no workflow-file change was needed.

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
ENV_FILE="${REPDOC_ENV_FILE:-$HOME/.repdoc-xyz.env}"

if [[ -f "$ENV_FILE" ]]; then
  set -a
  . "$ENV_FILE"
  set +a
fi

SFTP_HOST="${SFTP_HOST:-bdix15.secureservercompany.com}"
SFTP_PORT="${SFTP_PORT:-21}"
SFTP_USER="${SFTP_USER:-}"
SFTP_PASS="${SFTP_PASS:-}"

if [[ $# -eq 0 ]]; then
  echo "usage: $0 <repo-relative-file> [more-files...]" >&2
  exit 2
fi
if [[ -z "$SFTP_USER" || -z "$SFTP_PASS" ]]; then
  echo "missing FTP user/password (set SFTP_USER and SFTP_PASS)" >&2
  exit 2
fi
if ! command -v curl >/dev/null 2>&1; then
  echo "curl is required" >&2
  exit 2
fi

srcs=()
rels=()

for arg in "$@"; do
  if [[ "$arg" = /* ]]; then
    src="$arg"
  else
    src="$ROOT/$arg"
  fi
  if [[ ! -e "$src" ]]; then
    echo "missing file: $arg" >&2
    exit 2
  fi
  src="$(realpath "$src")"
  case "$src" in
    "$ROOT"/*) ;;
    *) echo "outside repository: $arg" >&2; exit 2 ;;
  esac
  if [[ ! -f "$src" || -L "$src" ]]; then
    echo "not a regular file: $arg" >&2
    exit 2
  fi
  rel="${src#"$ROOT"/}"
  if ! [[ "$rel" =~ ^[A-Za-z0-9._/-]+$ ]] || [[ "$rel" == *..* ]]; then
    echo "unsafe path: $arg" >&2
    exit 2
  fi
  case "$rel" in
    .git/*|.github/*|scripts/*|tests/*|android/*|cgi-bin/*|tools/votersearch/data/*|tools/votersearch-V2/photos/*)
      echo "refusing protected path: $rel" >&2; exit 2 ;;
    love/repdoc.db|love/seo-controls.json|love/gsc-cache.json|love/gsc-oauth.json|love/hosting-config.php|love/mail-config.php|.env|php.ini|access_log|.DS_Store)
      echo "refusing protected file: $rel" >&2; exit 2 ;;
    tools/vwb/extension.zip) ;;  # runtime asset: extension download served from the site
    *.md|*.log|*.zip|*.bak|*.old|*.backup)
      echo "refusing non-runtime file: $rel" >&2; exit 2 ;;
  esac

  srcs+=("$src")
  rels+=("$rel")
done

start=$(date +%s)
for i in "${!rels[@]}"; do
  rel="${rels[$i]}"
  src="${srcs[$i]}"
  url="ftp://${SFTP_HOST}:${SFTP_PORT}/${rel}"
  if curl -sS --fail --ftp-pasv --ftp-create-dirs --ssl-reqd \
        --connect-timeout 20 --max-time 180 \
        -T "$src" --user "${SFTP_USER}:${SFTP_PASS}" "$url"; then
    echo "FTPS uploaded: $rel"
  else
    echo "FTPS failed, retrying plain FTP: $rel"
    curl -sS --fail --ftp-pasv --ftp-create-dirs \
          --connect-timeout 20 --max-time 180 \
          -T "$src" --user "${SFTP_USER}:${SFTP_PASS}" "$url"
    echo "FTP uploaded: $rel"
  fi
done
end=$(date +%s)
printf 'deployed %d file(s) in %ss\n' "${#rels[@]}" "$((end-start))"
printf '  %s\n' "${rels[@]}"
