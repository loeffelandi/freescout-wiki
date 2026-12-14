# Wiki

FreeScout module that connects knowledge bases to support tickets. Outline is the stable provider. Docmost, BookStack, and Confluence Cloud ship as **beta / untested** providers — see [docs/providers.md](docs/providers.md).

License: [MIT](LICENSE). FreeScout itself remains AGPL; this module is a separate work under MIT, matching our other FreeScout modules.

## Requirements

- FreeScout with the official Teams module
- PHP 8.1+
- A knowledge base reachable over public HTTPS (Outline stable; others beta)

## Installation

This repository is the FreeScout module. Deploy it as `Modules/Wiki` (here: `/data/Modules/Wiki`).

```bash
docker cp . freescout-app:/data/Modules/Wiki
docker exec freescout-app chown -R nginx:www-data /data/Modules/Wiki
docker exec -u nginx -w /www/html freescout-app php artisan module:enable Wiki
docker exec -u nginx -w /www/html freescout-app php artisan freescout:module-install wiki
```

Then create named knowledge providers (type + HTTPS base URL) under Manage → Settings → Wiki, and per-team connections (provider entry + API key) under Manage → Wiki teams.

## Tests

No FreeScout container required:

```bash
bash tests/run.sh
```

Or in the FreeScout app container:

```bash
docker exec -u nginx -w /data/Modules/Wiki freescout-app bash tests/run.sh
```

## Contributing

`main` requires a pull request for everyone except repository admins, who may push directly when needed.

External contributors open a pull request against `main`. Direct pushes to `main` are blocked for non-admins. Repository admins may bypass the rule when needed.

## OpenSpec

Behaviour lives under `openspec/`. Architecture decisions under `docs/architecture/decisions/` (managed with `adr-tools`).

