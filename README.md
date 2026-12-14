<p align="center">
  <img src="Public/img/logo.svg" width="88" alt="Wiki Connector">
</p>

<h1 align="center">Wiki Connector</h1>

<p align="center">
  <strong>Connect your knowledge base to FreeScout.</strong><br>
  Mailboxes, and teams when that module is installed.
</p>

<p align="center">
  <a href="https://github.com/NeptunedGmbH/freescout-wiki/releases/latest"><img src="https://img.shields.io/github/v/release/NeptunedGmbH/freescout-wiki?label=release" alt="Release"></a>
  <img src="https://img.shields.io/badge/FreeScout-1.8.246%2B-2ea44f" alt="FreeScout 1.8.246+">
  <img src="https://img.shields.io/badge/PHP-8.1%2B-777BB4" alt="PHP 8.1+">
  <img src="https://img.shields.io/badge/license-MIT-blue" alt="MIT">
</p>

<p align="center">
  <strong>Outline</strong> is the provider to run in production.<br>
  Docmost, BookStack, and Confluence Cloud are beta.
</p>

1. **On the ticket.** Search and read the attached wiki, link a page, leave an internal note, share a customer link, or create a document.
2. **AI connector.** Ask those pages through your own OpenAI-compatible endpoint. Answers cite the articles.

## On a ticket

The sidebar uses the wikis attached to that ticket. A mailbox attachment applies only to tickets in that mailbox. A team attachment applies to every ticket the agent can open, and only when the Teams module is active. Each attachment has its own service-account API key. If both point at the same provider, the same page appears once and is read with the mailbox key first. If that key fails, the team key is tried and its hits stay.

**Search and read.** The sidebar searches those wikis. Opening a hit renders the article in the panel, with the hit list still on the left. Another control opens the page in the knowledge base.

**Link.** Link keeps the page on the ticket. Unlink removes it there. The wiki page itself stays unchanged.

**Internal note.** The note button writes an agent note on the ticket. The note is the page title as a link that opens the article in the wiki panel again. The customer does not receive it.

**Share with customer.** Where the provider supports it, the agent sends a public link. The internal page URL stays in FreeScout. Outline links last 1 to 7 days and are not indexed. Shares already sent stay listed on the ticket. In the reply editor the book button prepares that customer link. In a note, the same button inserts the panel link.

**New document.** Create draft opens an editor filled with the ticket link, the customer, and the last customer message. Each mailbox or team attachment chooses the place and what happens on save. Fixed sends every new document to one place. Free lets the agent pick a collection or page the key can edit. The publish rule is always an unpublished draft, always published, or the agent's choice at save time. Providers that cannot store an unpublished draft publish immediately. Saving links the new page to the ticket.

<p align="center">
  <img src="docs/screenshots/ticket-sidebar.png" alt="Wiki search in the ticket sidebar" width="720">
</p>

<p align="center">
  <img src="docs/screenshots/search.png" alt="Article open in the wiki panel" width="720">
</p>

<p align="center">
  <img src="docs/screenshots/draft-place.png" alt="Choose a place for a new wiki document" width="480">
  <img src="docs/screenshots/draft.png" alt="Draft editor filled from the ticket" width="480">
</p>

## AI connector

Wiki ask is the AI connector on the ticket. It uses the OpenAI-compatible endpoint you configure under **Manage → Settings → Wiki**. The API key stays on the server. When an endpoint is saved, the sidebar and the wiki panel gain an **Ask** tab. Without one, the ticket stays full-text search.

The model answers from the article text of the attached wiki, not from the open web. Citations appear inline as `[1]` and `[2]`, and the panel lists those sources so the agent can open the page. **Ask from ticket** builds the question from the conversation. **Add answer as note** stores the answer as an internal note the customer never sees. Earlier answers stay on the ticket until an agent removes them.

| | |
| --- | --- |
| **Presets** | OpenAI, Gemini (Google AI Studio), DeepSeek, xAI, Mistral, Groq, Perplexity, Together AI, Fireworks AI, OpenRouter |
| **Custom** | Any OpenAI-compatible base URL, then **Load models** |
| **Prompt** | Editable. Grounding to the wiki text and source citations stay enforced |
| **Scope** | The wikis attached to that ticket. Wiki ask does not call FreeScout AI Integration |

<p align="center">
  <img src="docs/screenshots/ask.png" alt="Ask answer with sources" width="720">
</p>

<p align="center">
  <img src="docs/screenshots/ask-sidebar.png" alt="Ask in the narrow sidebar" width="250">
</p>

## Knowledge providers

**Version 1.0 supports Outline.** That is the provider to run in production.

Docmost, BookStack, and Confluence Cloud ship as beta. They are written from public API docs and have not been tested against a live instance. Credentials and limits are in [docs/providers.md](docs/providers.md).

> [!NOTE]
> We are looking for people who run one of those products, or another knowledge base, and can help finish the integration. A useful report is a connection test, search, reading an article, and creating a document, plus what failed and which versions you used. Open an issue or a pull request.

Providers, mailbox and team keys, and the AI connector are set under Manage → Settings → Wiki.

<p align="center">
  <img src="docs/screenshots/settings.png" alt="Wiki settings with providers and the AI connector" width="720">
</p>

## Requirements

- FreeScout 1.8.246 or newer
- PHP 8.1+
- A knowledge base reachable over public HTTPS
- An OpenAI-compatible HTTPS endpoint, only if you want Wiki ask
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
4. **AI connector.** Choose a preset or paste an OpenAI-compatible base URL, save the API key, and load a model. Leave the endpoint empty to keep full-text search only.
5. A mailbox key is visible only on tickets in that mailbox. A team key stays available on every ticket the agent can open. If both apply to the same ticket and the same provider, the same page appears once and is read with the mailbox key first. If that key fails, the team key is tried and its hits stay.

## Tests

```bash
bash tests/run.sh
```

Inside the app container:

```bash
docker exec -u nginx -w /data/Modules/Wiki freescout-app bash tests/run.sh
```

## UpdateGuard

[UpdateGuard](https://github.com/00MY00/UpdateGuard) checks this module from `module.json`. The read-only command is `wiki:health`:

```bash
php artisan wiki:health
php artisan wiki:health --json
```

Exit code 0 means healthy. The command does not write, does not migrate, and does not open a connection. It checks the module files, classes, views, routes, public assets, wiki tables, the matching version in `version.txt`, and `interop.json`.

`version.txt` on `main` is the version line. A release publishes `Wiki.zip`. `scripts/sha256sums.sh` writes `SHA256SUMS` as `<64 hex>  Wiki.zip`. The workflow `.github/workflows/sha256sums.yml` attaches that file to a release that already contains `Wiki.zip`.

Teams is an optional integration in `interop.json`. Mailbox attachments work without it. New tables and columns stay readable by the previous version, so `updateGuard.migrations` is `backward-compatible`.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md).
