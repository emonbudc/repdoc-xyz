#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
ENV_FILE="${REPDOC_ENV_FILE:-$HOME/.repdoc-xyz.env}"

if [[ -f "$ENV_FILE" ]]; then
  set -a
  . "$ENV_FILE"
  set +a
fi

SFTP_HOST="${SFTP_HOST:-cpanel.repdoc.xyz}"
SFTP_PORT="${SFTP_PORT:-8335}"
SFTP_USER="${SFTP_USER:-${FTP_USER:-}}"
SFTP_PASS="${SFTP_PASS:-${FTP_PASS:-}}"
REMOTE_ROOT="${REPDOC_REMOTE_ROOT:-public_html}"

if [[ $# -eq 0 ]]; then
  echo "usage: $0 <repo-relative-file> [more-files...]" >&2
  exit 2
fi
if [[ -z "$SFTP_USER" || -z "$SFTP_PASS" ]]; then
  echo "missing SFTP user/password (set SFTP_USER/SFTP_PASS or FTP_USER/FTP_PASS)" >&2
  exit 2
fi
if ! command -v sshpass >/dev/null 2>&1; then
  echo "sshpass is required (pkg install sshpass)" >&2
  exit 2
fi

batch="$(mktemp)"
trap 'rm -f "$batch"' EXIT
remote_files=()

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
    love/repdoc.db|love/seo-controls.json|love/gsc-cache.json|love/gsc-oauth.json|love/hosting-config.php|.env|php.ini|access_log|.DS_Store)
      echo "refusing protected file: $rel" >&2; exit 2 ;;
    *.md|*.log|*.zip|*.bak|*.old|*.backup)
      echo "refusing non-runtime file: $rel" >&2; exit 2 ;;
  esac

  remote="$REMOTE_ROOT/$rel"
  remote_dir="$(dirname "$remote")"
  cur="$REMOTE_ROOT"
  printf -- '-mkdir "%s"\n-chmod 755 "%s"\n' "$cur" "$cur" >> "$batch"
  if [[ "$remote_dir" != "$REMOTE_ROOT" ]]; then
    IFS='/' read -r -a parts <<< "${remote_dir#"$REMOTE_ROOT"/}"
    for part in "${parts[@]}"; do
      cur="$cur/$part"
      printf -- '-mkdir "%s"\n-chmod 755 "%s"\n' "$cur" "$cur" >> "$batch"
    done
  fi
  printf 'put "%s" "%s"\nchmod 644 "%s"\n' "$src" "$remote" "$remote" >> "$batch"
  remote_files+=("$remote")
done

start=$(date +%s)
SSHPASS="$SFTP_PASS" sshpass -e sftp -P "$SFTP_PORT" -o StrictHostKeyChecking=no -o UserKnownHostsFile=/dev/null -oLogLevel=ERROR "$SFTP_USER@$SFTP_HOST" < "$batch"
end=$(date +%s)
printf 'deployed %d file(s) in %ss\n' "${#remote_files[@]}" "$((end-start))"
printf '  %s\n' "${remote_files[@]}"
