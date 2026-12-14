# Knowledge providers

The Wiki module talks to knowledge bases only through `KnowledgeProvider`. Sidebar, share, and draft flows never import a concrete vendor client. Providers are registered in `ProviderRegistry` (see `Providers/WikiServiceProvider.php`).

## Stable vs beta

| Provider | Id | Maturity | Customer share | Unpublished drafts | Draft editor dialect / format |
|---|---|---|---|---|---|
| Outline | `outline` | Stable | Yes, with 1–7 day expiry and noindex | Yes (`publish: false/true`) | `outline_gfm` (`markdown`) |
| Docmost | `docmost` | **Beta, untested** | Yes, noindex, **no API expiry** | No (always published) | `gfm` (`markdown`) |
| BookStack | `bookstack` | **Beta, untested** | No | No (always published) | `gfm` (`markdown`) |
| Confluence Cloud | `confluence` | **Beta, untested** | No (public links not creatable via REST) | Yes (`status: draft/current`) | `confluence_storage` (`html`) |

Beta means: implemented from public API docs only, not verified against a live instance in this project. Labels in the admin UI show `(Beta)`.

## Named providers (base URL per entry)

Admins create **named provider entries** under Manage → Settings → Wiki: display name, registry type, and HTTPS base URL. Teams then pick one entry and keep their own API key. Two entries may share the same type with different hosts (e.g. two Outline instances).

Legacy `wiki.base_url` is migrated into entries on upgrade; runtime uses the entry URL, not the global option.

## Credentials (team `api_key` field)

| Provider | Format |
|---|---|
| Outline | Bearer API key (`ol_api_…`) |
| Docmost | Bearer API key (Enterprise feature) |
| BookStack | `tokenId:tokenSecret` |
| Confluence Cloud | `email:apiToken` |

Keys stay encrypted on the server. Inputs that look like URLs are rejected.

## Contract (what every provider must do)

- `testConnection`, `search`, `read`
- `writableTree` / `hasWritableCollection` / `canWritePlace` (must reflect actual write permissions, e.g. Outline `policies[].abilities.createDocument`, and return accurate `parent_id` links for the hierarchical placement tree)
- `supportsUnpublishedDraft(): bool` — declares whether the API supports saving an unpublished draft separately from a published page. Drives the global per-provider setting under *Settings → Wiki → New documents from tickets* (`publish` / `draft` / `choice`); providers returning `false` are locked to `publish` immediately.
- `draftEditorSpec(): array` — declares the editor dialect and toolbar capabilities for creating documents from tickets:
  - `flavor`: `'outline_gfm'`, `'gfm'`, or `'confluence_storage'` (controls client-side HTML → target-format serialization)
  - `content_format`: `'markdown'` or `'html'` (passed to `createDraft()` as `$draft['content_format']`)
  - `features`: boolean map (`headings`, `strikethrough`, `tables`, `blockquote`, `code_block`, `hr`, `links`) controlling which buttons appear in the ticket WYSIWYG editor
- `createDraft($baseUrl, $teamApiKey, array $draft)` — receives `title`, `text`, `content_format`, `collection_id`, `parent_document_id`, and `publish` (boolean enforced server-side from the per-provider policy). Providers accepting HTML (`content_format === 'html'`, e.g. Confluence Storage Format) must purify HTML before sending.
- optional customer share: `supportsCustomerLink`, `supportsShareExpiry`, `findActiveShare`, `canCreateShare`, `customerLink`
- `renderHtml` + `readerCssClass` (each vendor’s own style; Outline flavor stays Outline-only)
- `isBeta` + `maturityNote` for admin hints

HTTP goes through `HttpTransport` (`postJson` Bearer shortcut, or `requestJson` with method + Authorization header). HTTPS only, no redirects, short timeouts.

## Known beta limits

- **Docmost:** Official API keys need Enterprise. Shares cannot set expiry via API; the UI warns and omits the day picker. Draft = normal page create.
- **BookStack:** No share-link API; customer share button stays hidden. Draft = normal page create. Write rights are best-effort (listable ≈ writable).
- **Confluence Cloud:** No REST to create public links. Renderer prefers `export_view` HTML. Auth is email + API token.

## Call for support

If you run **Docmost (EE)**, **BookStack**, or **Confluence Cloud**, please help validate:

1. Connection test on Manage → Wiki teams  
2. Search and read from a ticket sidebar  
3. Draft create (fixed or free placement)  
4. Docmost only: customer share (noindex, no expiry warning)

Open an issue or PR with what worked, API quirks, and version numbers. Untested beta code should not be treated as production-ready until someone with access confirms it.

## Adding another provider

1. Implement `KnowledgeProvider` under `Knowledge/<Vendor>/` (client + provider + renderer), including `supportsUnpublishedDraft()`, `draftEditorSpec()`, and honoring `$draft['publish']` + `$draft['content_format']` in `createDraft()`.  
2. Register it in `WikiServiceProvider`.  
3. Add FakeHttp unit tests (no live network in CI), covering `writableTree`, `draftEditorSpec`, and `createDraft`.  
4. Document credentials, draft/publish behavior, editor dialect, and limits here.  
5. Prefer an OpenSpec change if behaviour of the contract changes.
