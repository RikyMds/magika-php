#!/bin/sh
# Installs a portable Python with Magika in your home folder, for servers where
# you have no root, an old system Python, an old glibc or no `xz`.
#
#   sh install-magika.sh                 # installs into ~/magika
#   MAGIKA_HOME=~/tools/magika sh install-magika.sh
#
# Then use ~/magika/python/bin/python3 as MAGIKA_PYTHON.
#
# The Python comes from astral-sh/python-build-standalone (the builds uv uses).
# The download is checked against the SHA256SUMS file of the same release.
set -eu

DEST="${MAGIKA_HOME:-$HOME/magika}"
PY_SERIES="${PY_SERIES:-3.12}"
RELEASES="https://api.github.com/repos/astral-sh/python-build-standalone/releases/latest"

say() { printf '%s\n' "$*"; }
die() { printf 'ERROR: %s\n' "$*" >&2; exit 1; }

case "$(uname -s)" in
    Linux) ;;
    *) die "this script is for Linux servers. Elsewhere: pip install magika (Python 3.8+)." ;;
esac
case "$(uname -m)" in
    x86_64|amd64) TRIPLE="x86_64-unknown-linux-gnu" ;;
    aarch64|arm64) TRIPLE="aarch64-unknown-linux-gnu" ;;
    *) die "unsupported CPU: $(uname -m)" ;;
esac

if command -v curl >/dev/null 2>&1; then
    fetch() { curl -fsSL "$1" -o "$2"; }
elif command -v wget >/dev/null 2>&1; then
    fetch() { wget -q "$1" -O "$2"; }
else
    die "neither curl nor wget is available"
fi

if command -v sha256sum >/dev/null 2>&1; then
    sha256() { sha256sum "$1" | cut -d' ' -f1; }
elif command -v shasum >/dev/null 2>&1; then
    sha256() { shasum -a 256 "$1" | cut -d' ' -f1; }
else
    die "neither sha256sum nor shasum is available"
fi

if [ -x "$DEST/python/bin/python3" ]; then
    say "A Python already exists in $DEST/python. Remove that folder to reinstall."
else
    WORK="$(mktemp -d)"
    trap 'rm -rf "$WORK"' EXIT

    say "Looking up the latest python-build-standalone release..."
    if [ -n "${GITHUB_TOKEN:-}" ] && command -v curl >/dev/null 2>&1; then
        # Optional, avoids the anonymous API rate limit (used in CI).
        curl -fsSL -H "Authorization: Bearer $GITHUB_TOKEN" "$RELEASES" -o "$WORK/release.json" || die "cannot reach api.github.com"
    else
        fetch "$RELEASES" "$WORK/release.json" || die "cannot reach api.github.com"
    fi
    URLS="$(grep -o '"browser_download_url": *"[^"]*"' "$WORK/release.json" | sed 's/.*"\(https[^"]*\)"/\1/')"

    # The "stripped" build has no debug symbols: about 150 MB smaller on disk,
    # which matters with hosting quotas. Older releases only have the full one.
    BASE="cpython-$(printf '%s' "$PY_SERIES" | sed 's/\./\\./')\.[0-9]*%2B[0-9]*-$TRIPLE-install_only"
    TARBALL_URL="$(printf '%s\n' "$URLS" | grep -E "/${BASE}_stripped\.tar\.gz$" | head -n 1 || true)"
    [ -n "$TARBALL_URL" ] || TARBALL_URL="$(printf '%s\n' "$URLS" | grep -E "/${BASE}\.tar\.gz$" | head -n 1 || true)"
    SUMS_URL="$(printf '%s\n' "$URLS" | grep -E '/SHA256SUMS$' | head -n 1 || true)"
    [ -n "$TARBALL_URL" ] || die "no Python $PY_SERIES build for $TRIPLE in the latest release"
    [ -n "$SUMS_URL" ] || die "the release has no SHA256SUMS file"
    NAME="$(basename "$TARBALL_URL" | sed 's/%2B/+/g')"

    say "Downloading $NAME..."
    fetch "$TARBALL_URL" "$WORK/python.tar.gz"
    fetch "$SUMS_URL" "$WORK/SHA256SUMS"

    EXPECTED="$(grep " $NAME\$" "$WORK/SHA256SUMS" | cut -d' ' -f1 | head -n 1)"
    [ -n "$EXPECTED" ] || die "$NAME is not listed in SHA256SUMS"
    ACTUAL="$(sha256 "$WORK/python.tar.gz")"
    [ "$EXPECTED" = "$ACTUAL" ] || die "checksum mismatch for $NAME (expected $EXPECTED, got $ACTUAL)"
    say "Checksum OK."

    mkdir -p "$DEST"
    tar -xzf "$WORK/python.tar.gz" -C "$DEST"
    [ -x "$DEST/python/bin/python3" ] || die "unexpected archive layout"
fi

PY="$DEST/python/bin/python3"
say "Installing magika (this downloads onnxruntime, about 15 MB)..."
OMP_NUM_THREADS=1 "$PY" -m pip install --quiet --disable-pip-version-check --no-cache-dir --upgrade magika

VERSION="$(OMP_NUM_THREADS=1 "$PY" -c 'import magika; print(magika.__version__)')"
say ""
say "Done: magika $VERSION ($(du -sh "$DEST" | cut -f1) in $DEST)"
say "Set this in your app's configuration:"
say "  MAGIKA_PYTHON=$PY"
say "Then check it from PHP with: vendor/bin/magika-check --python=$PY"
