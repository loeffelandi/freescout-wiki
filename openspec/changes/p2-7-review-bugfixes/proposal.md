# Proposal

## Why

Ein Code-Review der Wiki-Integration hat mehrere funktionale, sicherheitsrelevante und Multi-Instanz-Bugs aufgedeckt: ein sicherer Fatal Error bei Confluence-Entwürfen (`SimpleHtmlRenderer::render()`), mögliches Senden eines gespeicherten API-Keys an einen anderen Provider-Host beim Wechseln der `provider_config_id`, Klartext-Keys in nicht markierten Array-Parametern bei `zend.exception_ignore_args = Off`, eine bei jedem Request laufende Legacy-Migration in `boot()`, inkonsistente `base_url`-Auflösung bei mehreren Named Providers desselben Typs, fehlende Erkennung von Docmost-Shares (`/share/…`) sowie ungepufferte Such-Requests mit Race Conditions im Frontend. Diese Bugfixes ändern bzw. schärfen testbares Systemverhalten und werden deshalb über OpenSpec abgesichert; reine Polish-, Übersetzungs- und Deploy-Themen bleiben separat geplant.

## What Changes

- **Geheimnis- & Einstellungs-Härtung (`team-wiki-access`):**
  - `WikiTeamController::test()` und `TeamConnection::save()` übernehmen einen gespeicherten Team-API-Key nur dann, wenn die gewählte `provider_config_id` unverändert bleibt; beim Wechsel auf einen anderen Provider-Eintrag muss ein neuer Key angegeben werden.
  - `#[\SensitiveParameter]` zusätzlich an allen Array-Parametern, die entschlüsselte `api_key`-Werte tragen (`DraftPlacement::capability`, `CustomerShareAction::resolveForConnections`, `TeamConnection::save`, `TeamConnection::publicView`).
  - `ProviderConfigs::migrateFromLegacy()` wird nicht mehr bei jedem Request in `boot()` gegen alle Teams ausgeführt, sondern einmalig per Guard-Option (idempotent) bzw. nur solange noch nicht migriert.
  - `WikiServiceProvider` validiert Provider-Änderungen in `settings.before_save` vor dem Schreiben, behandelt `missing_label` auch bei Updates und verhindert, dass `saveAi()` einen Provider-Fehler in `flash_error` überschreibt.
- **Provider-Bugfixes (`knowledge-provider`):**
  - `ConfluenceProvider::createDraft()` nutzt `SimpleHtmlRenderer::fromHtml()` statt der nicht existierenden Methode `SimpleHtmlRenderer::render()`; `ConfluenceProvider::search()` escaped Backslashes in CQL und fängt leere Suchbegriffe ab; WebUI-URLs werden ohne doppeltes `/wiki/wiki` oder fehlenden Slash zusammengesetzt.
  - `BookStackProvider::createDraft()` sendet bei `chapter:<id>` nur `chapter_id` ohne `book_id: 0`.
  - Alle Provider prüfen Pflichtschlüssel (`id`) in API-Antworten defensiv, sodass unerwartetes JSON unter PHP 8.5 keinen `Undefined array key`-500er auslöst.
- **Docmost-Share-Erkennung (`customer-article-share`):**
  - `WikiLink::linkOnce()` und `ShareSentMarker` erkennen neben Outline-Share-Pfaden (`/s/…`) auch Docmost-Share-Pfade (`/share/…`) derselben Origin und speichern den passenden Provider statt hart `'outline'`.
- **Multi-Instanz-, Input- & Frontend-Stabilität (`ticket-wiki-panel`):**
  - `TeamAccess::readFirst()` gibt die tatsächlich erfolgreiche `base_url` (und `team_id`) zurück; `WikiTicketController::read()` baut `outline_url` damit statt mit `connections[0]` und vermeidet mehrfache `readConnections()`-Aufrufe.
  - `InboundSearch::handle()` speichert `base_url` (und `provider_config_id`) in gecachten Treffern; `module.js` übergibt `team_id` beim Verknüpfen und `preferredBase` nach Entwurfserstellung.
  - Treffer-Deduplizierung (`TeamAccess::search`, `TicketPanel::payload`, `WikiAsk::sourceList`) berücksichtigt `base_url` bzw. `provider_config_id`, damit zwei Instanzen mit numerischen IDs (BookStack/Confluence) nicht kollidieren.
  - `TicketPanel::draftCapabilities()` nimmt den Provider-Typ mit in den Cache-Key auf.
  - `WikiTicketController::link()` und `note()` begrenzen `collection` auf 255 Zeichen; `WikiTicketController::ask()` begrenzt die Fragenlänge und prüft Modell + entschlüsselten API-Key vor dem ersten HTTP-Aufruf (`ai_incomplete`).
  - `Public/js/module.js` entprellt (debounce) Suchfeld-Eingaben und verhindert Out-of-order-Überschreibungen bei Suche und Modal-Reader per Request-Sequenznummer bzw. Abort.

## Capabilities

### New Capabilities

Keine.

### Modified Capabilities

- `team-wiki-access`: Kein stiller API-Key-Reuse über einen Provider-Config-Wechsel hinweg, Stacktrace-Schutz auch für Array-Parameter mit Klartext-Keys, einmalige Legacy-Migration ohne Per-Request-Team-Scan sowie konsistente Fehlerbehandlung beim Speichern der Wiki-Einstellungen.
- `knowledge-provider`: Funktionierende HTML-Draft-Erstellung, CQL-Escaping und URL-Normalisierung in `ConfluenceProvider`, saubere Chapter-Zuordnung in `BookStackProvider` sowie PHP-8.5-sichere Pflichtfeld-Prüfung in Provider-Antworten.
- `customer-article-share`: Erkennung von Kunden-Share-URLs über Outline (`/s/…`) hinaus für Docmost (`/share/…`) bei Link-Upgrades und `wiki_share_sends`-Markern.
- `ticket-wiki-panel`: Origin-korrekte `base_url`-Auflösung und kollisionsfreie Deduplizierung bei mehreren Named Providers desselben Typs, Eingabe-Validierung an `link`/`note`/`ask`, Provider-bewusster Draft-Capability-Cache sowie entprellte und race-condition-freie Suche/Reader-Anzeige im Frontend.

## Impact

- Betroffene PHP-Dateien: `Http/Controllers/WikiTeamController.php`, `Http/Controllers/WikiTicketController.php`, `Providers/WikiServiceProvider.php`, `Entities/WikiLink.php`, `Support/TeamConnection.php`, `Support/TeamAccess.php`, `Support/DraftPlacement.php`, `Support/CustomerShareAction.php`, `Support/InboundSearch.php`, `Support/TicketPanel.php`, `Support/ProviderConfigs.php`, `Support/ShareSentMarker.php`, `Support/WikiAsk.php`, `Knowledge/Confluence/ConfluenceProvider.php`, `Knowledge/BookStack/BookStackProvider.php`, `Knowledge/Outline/OutlineProvider.php`, `Knowledge/Docmost/DocmostProvider.php`.
- Betroffene Frontend-Datei: `Public/js/module.js`.
- Tests: Erweiterung der bestehenden PHP-Testsuite unter `tests/` (insbesondere `confluence_provider_test.php`, `bookstack_provider_test.php`, `docmost_provider_test.php`, `customer_share_test.php`, `team_connection_test.php`, `team_access_test.php`, `provider_configs_test.php`, `sensitive_param_test.php`, `wiki_ask_test.php`).
- Explizit außerhalb dieses OpenSpec-Changes (separat geplant): Live-Deployment-Bereinigung (`chown nginx:www-data`, Ausschluss von `.git`/`.cursor`/`tests`/`openspec`), fehlende i18n-Strings in `de.json`/`en.json`, `OutlineRenderer`-Feinschliff und `WikiAsk::postJsonLong()`-Refactoring.
