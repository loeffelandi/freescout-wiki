# Contributing

## Pull requests

Open a PR against `main`. CI runs `bash tests/run.sh`.

Do not push directly to `main` unless you are a repository admin and intentionally bypass the branch rule.

## Development

1. Spec behaviour with OpenSpec changes under `openspec/changes/`.
2. Record structural decisions with `adr-tools` (`VISUAL=true adr new …`).
3. Implement, then run `bash tests/run.sh`.

## Beta providers

Docmost, BookStack, and Confluence Cloud are documented in [docs/providers.md](docs/providers.md). They are built from public API docs and marked untested. If you have access to one of those products, please validate connection/search/read/draft/(share) and open an issue or PR.

## Deploy

Copy the module into FreeScout without `.git/`, `.agents/`, `openspec/`, `docs/`, or `tests/`. `git archive` already drops those paths via `.gitattributes`. After copy, set ownership to `nginx:www-data` and run module migrations as the `nginx` user.
