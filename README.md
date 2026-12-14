# Wiki

Connects a knowledge base to FreeScout tickets. From the conversation sidebar an agent can search and read articles, link a page to the ticket, create a document in the wiki, or share a link with the customer.

Outline is the supported provider. Docmost, BookStack, and Confluence Cloud are included as beta and have not been tested against a live instance. Details, credentials, and limits are in [docs/providers.md](docs/providers.md).

## Requirements

- FreeScout 1.8.246 or newer, with the official Teams module
- PHP 8.1+
- A knowledge base reachable over public HTTPS

## Installation

Copy this repository into `Modules/Wiki`, then enable it and run its install:

```bash
docker cp . freescout-app:/data/Modules/Wiki
docker exec freescout-app chown -R nginx:www-data /data/Modules/Wiki
docker exec -u nginx -w /www/html freescout-app php artisan module:enable Wiki
docker exec -u nginx -w /www/html freescout-app php artisan freescout:module-install wiki
```

## Setup

1. **Manage → Settings → Wiki.** Add a provider: display name, type, and the HTTPS base URL.
2. **Manage → Wiki teams.** Attach a FreeScout team to that provider and paste the service-account API key. The key stays on the server. The team sees whatever that key can see in the knowledge base.

**Wiki ask** on the same settings page is optional. Without an endpoint the sidebar stays full-text search. The module does not call FreeScout AI Integration.

## Tests

```bash
bash tests/run.sh
```

Inside the app container:

```bash
docker exec -u nginx -w /data/Modules/Wiki freescout-app bash tests/run.sh
```

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md).
