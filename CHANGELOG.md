# Changelog

All notable changes to this project are documented here. The project follows [Semantic Versioning](https://semver.org/).

## [1.0.0] - 2026-11-30

First public release.

- `Magika`: runs Google's Magika Python package through `proc_open()`, one process per batch of files, with a timeout and onnxruntime forced to a single thread.
- `FileTypeDetector` and `Detection`: real type, extension check and content allow-lists, with automatic fallback to `finfo`.
- `bin/magika-check`: step-by-step diagnostic for a server.
- `scripts/install-magika.sh`: checksum-verified portable Python plus Magika in the home folder, no root needed.
