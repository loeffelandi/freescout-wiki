# Wiki

FreeScout module that connects open-source knowledge bases to support tickets. Outline is the first provider. Teams get their own service-account key; agents search and read from the ticket sidebar.

License: [MIT](LICENSE). FreeScout itself remains AGPL; this module is a separate work under MIT, matching our other FreeScout modules.

## Requirements

- FreeScout with the official Teams module
- PHP 8.1+
- An Outline instance reachable over public HTTPS (for the Outline provider)

## Installation

This repository is the FreeScout module. Deploy it as `Modules/Wiki` (here: `/data/Modules/Wiki`).

```bash
docker cp . freescout-app:/data/Modules/Wiki
docker exec freescout-app chown -R nginx:www-data /data/Modules/Wiki
docker exec -u nginx -w /www/html freescout-app php artisan module:enable Wiki
docker exec -u nginx -w /www/html freescout-app php artisan freescout:module-install wiki
```

Then set the base URL and admin API key under Manage → Settings → Wiki, and per-team connections under Manage → Wiki teams.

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

