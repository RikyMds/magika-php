# Magika on shared hosting

This guide is for accounts where you have SSH access but no root: Hostinger, SiteGround, A2, IONOS, cPanel/Plesk hosts and the like. Everything is installed in your home folder.

## 1. Check what your PHP allows

```bash
php -r 'var_dump(function_exists("proc_open"));'
```

`bool(true)` is all you need. `exec()` and `shell_exec()` being disabled does not matter. If `proc_open()` is disabled too, Magika cannot run from PHP on that account: `FileTypeDetector` will still work, using `finfo` only.

## 2. Install Python and Magika

```bash
sh vendor/rikymds/magika-php/scripts/install-magika.sh
```

The script:

1. Asks the GitHub API for the latest [python-build-standalone](https://github.com/astral-sh/python-build-standalone) release (the self-contained Python builds that `uv` uses).
2. Downloads Python 3.12 for your CPU (x86_64 or aarch64), preferring the build without debug symbols.
3. Checks the file against the release's `SHA256SUMS` and stops if it doesn't match.
4. Unpacks it into `~/magika/python` (a `.tar.gz`, so `xz` is not needed).
5. Runs `pip install magika` with that Python, without keeping pip's cache.

It takes about a minute and uses roughly **300 MB** of disk, most of it onnxruntime and numpy. Options, as environment variables:

| Variable | Default | |
| --- | --- | --- |
| `MAGIKA_HOME` | `~/magika` | Where to install |
| `PY_SERIES` | `3.12` | Python version series |

Running it again does not download Python a second time; it only updates Magika.

### By hand

If you prefer to do it yourself, or the script can't reach the GitHub API:

```bash
mkdir -p ~/magika && cd ~/magika
# Pick the file for your CPU from https://github.com/astral-sh/python-build-standalone/releases
# (cpython-3.12.X+DATE-x86_64-unknown-linux-gnu-install_only_stripped.tar.gz)
# and check it against SHA256SUMS from the same release.
curl -fLO 'https://github.com/astral-sh/python-build-standalone/releases/download/<DATE>/<FILE>'
sha256sum <FILE>
tar -xzf <FILE>
~/magika/python/bin/python3 -m pip install --no-cache-dir magika
```

## 3. Tell your app where Python is

```dotenv
MAGIKA_PYTHON=/home/<you>/magika/python/bin/python3
```

Use the absolute path. PHP running under the web server does not expand `~`, and its `PATH` may differ from your SSH session.

## 4. Check it

```bash
vendor/bin/magika-check --python=/home/<you>/magika/python/bin/python3
```

Run it once more from the web server's point of view if you can (a cron job or a temporary script), since some hosts give PHP-FPM tighter limits than SSH.

## Troubleshooting

**`Python interpreter not found`** although the file exists. Your host probably restricts PHP with `open_basedir`, and `~/magika` is outside it. Install Magika inside a folder PHP can read (for example next to your project: `MAGIKA_HOME=/home/<you>/domains/example.com/magika`) or add the folder to `open_basedir` in your PHP settings.

**`Resource temporarily unavailable`** or `pthread_create failed`. onnxruntime tried to start one thread per CPU core and hit the account's process limit. The bundled helper forces a single thread; if you see this, make sure you are using `resources/magika_helper.py` from this package and not your own script.

**`Python cannot import magika`.** `MAGIKA_PYTHON` points to a different Python from the one you installed Magika into (for example the system `/usr/bin/python3`). Point it to `~/magika/python/bin/python3`.

**`Magika did not answer within 10.0 s`**, only the first time. Starting Python and loading onnxruntime from a cold disk cache can be slow on busy servers. Give it more room: `new Magika($python, timeout: 20)` or `MAGIKA_TIMEOUT=20`. Normal runs take 0.2–0.3 s.

**pip fails to install onnxruntime.** Your server's glibc is older than 2.28 (check with `ldd --version`), and there is no prebuilt onnxruntime for it. There is no simple workaround: use `finfo` only, or ask your host for a newer server.

**The official `magika` binary fails with `GLIBC_2.38 not found`.** Expected on many servers, and the reason this package uses the Python package instead. You can ignore the binary that pip installs in `~/magika/python/bin/magika`.

## Updating

```bash
~/magika/python/bin/python3 -m pip install --no-cache-dir --upgrade magika
vendor/bin/magika-check --python=/home/<you>/magika/python/bin/python3
```

A new Magika version can change the model and therefore a few labels. Run your tests after updating.

## Uninstalling

Delete `~/magika`. Nothing is installed anywhere else.
