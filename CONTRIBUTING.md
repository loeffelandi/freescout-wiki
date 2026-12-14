# Contributing

## Pull requests

Open a PR against `main`. CI runs `bash tests/run.sh`.

Do not push directly to `main` unless you are a repository admin and intentionally bypass the branch rule.

## Development

1. Spec behaviour with OpenSpec changes under `openspec/changes/`.
2. Record structural decisions with `adr-tools` (`VISUAL=true adr new …`).
3. Implement, then run `bash tests/run.sh`.
