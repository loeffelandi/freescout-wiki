# Wiki

Connects a knowledge base to FreeScout tickets. From the conversation sidebar an agent can search and read articles, link a page to the ticket, create a document in the wiki, or share a link with the customer.

Outline is the supported provider. Docmost, BookStack, and Confluence Cloud are included as beta and have not been tested against a live instance. Details, credentials, and limits are in [docs/providers.md](docs/providers.md).

## Requirements

- FreeScout 1.8.246 or newer
- PHP 8.1+
- A knowledge base reachable over public HTTPS
- The official Teams module only if you attach teams. Mailbox attachments work without it.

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
2. On that provider, attach mailboxes and, when the Teams module is active, teams. Each attachment has its own service-account API key. The key stays on the server.
3. A mailbox key is visible only on tickets in that mailbox. A team key stays available on every ticket the agent can open. If both apply to the same ticket and the same provider, the same page appears once and is read with the mailbox key first. If that key fails, the team key is tried and its hits stay.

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
