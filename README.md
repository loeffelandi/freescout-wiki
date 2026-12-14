# Wiki Connector

Connects a knowledge base to FreeScout tickets. On a conversation an agent can search and read articles, link a page to the ticket, leave an internal note, share a link with the customer, or create a document in the wiki.

Outline is the supported provider. Docmost, BookStack, and Confluence Cloud are included as beta and have not been tested against a live instance. Details, credentials, and limits are in [docs/providers.md](docs/providers.md).

## On a ticket

The sidebar uses the wikis attached to that ticket. A mailbox attachment applies only to tickets in that mailbox. A team attachment applies to every ticket the agent can open, and only when the Teams module is active. Each attachment has its own service-account API key. If both point at the same provider, the same page appears once and is read with the mailbox key first. If that key fails, the team key is tried and its hits stay.

**Search and read.** The sidebar searches those wikis. Opening a hit renders the article in the panel, with the hit list still on the left. Another control opens the page in the knowledge base.

**Link.** Link keeps the page on the ticket. Unlink removes it there. The wiki page itself stays unchanged.

**Internal note.** The note button writes an agent note on the ticket. The note is the page title as a link that opens the article in the wiki panel again. The customer does not receive it. Wiki ask can save an answer as the same kind of note.

**Share with customer.** Where the provider supports it, the agent sends a public link. The internal page URL stays in FreeScout. Outline links last 1 to 7 days and are not indexed. Shares already sent stay listed on the ticket. In the reply editor the book button prepares that customer link. In a note, the same button inserts the panel link.

**New document.** Create draft opens an editor filled with the ticket link, the customer, and the last customer message. Each mailbox or team attachment chooses the place and what happens on save. Fixed sends every new document to one place. Free lets the agent pick a collection or page the key can edit. The publish rule is always an unpublished draft, always published, or the agent's choice at save time. Providers that cannot store an unpublished draft publish immediately. Saving links the new page to the ticket.

**Wiki ask** is optional. Ask, or ask from the ticket, answers from the attached pages and lists each source. Previous answers stay on the ticket until removed. Without an endpoint the sidebar stays full-text search. The module does not call FreeScout AI Integration.

## Screenshots

Search runs in the ticket sidebar. The panel opens the article next to the hit list.

![Wiki search in the ticket sidebar](docs/screenshots/ticket-sidebar.png)

![Article open in the wiki panel](docs/screenshots/search.png)

Wiki ask answers from the attached pages and lists each source. The same view fits the narrow sidebar.

<img src="docs/screenshots/ask.png" alt="Ask answer with sources" width="680">
<img src="docs/screenshots/ask-sidebar.png" alt="Ask in the narrow sidebar" width="250">

Free placement asks for a writable place, then opens the editor filled from the ticket.

![Choose a place for a new wiki document](docs/screenshots/draft-place.png)

![Draft editor filled from the ticket](docs/screenshots/draft.png)

Providers, mailbox and team keys, and the optional ask endpoint are set under Manage → Settings → Wiki.

![Wiki settings](docs/screenshots/settings.png)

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
3. On each attachment, set where new documents go and whether they are saved as drafts, published immediately, or chosen by the agent.
4. A mailbox key is visible only on tickets in that mailbox. A team key stays available on every ticket the agent can open. If both apply to the same ticket and the same provider, the same page appears once and is read with the mailbox key first. If that key fails, the team key is tried and its hits stay.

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
