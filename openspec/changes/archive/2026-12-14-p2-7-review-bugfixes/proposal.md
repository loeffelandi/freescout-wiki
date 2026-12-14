# Proposal

## Why

Nach dem ersten Code-Review sowie den nachfolgenden Änderungen (Settings-UI-Umbau mit `WikiAiController`, `p2-8-wiki-ask-cache`, `p2-8-mailbox-attachment`) sind einige frühere Befunde bereits behoben (`readFirst()`-`base_url`, `InboundSearch`, Treffer-Deduplizierung in `TeamAccess`/`TicketPanel`, `draftCapabilities`-Cache-Key, Settings-Save-Wipe), aber sowohl offene Kernbugs als auch neue Sicherheits- und Stabilitätslücken bestehen weiterhin:
- Ein gespeicherter KI-API-Schlüssel wird in `WikiAiController::models()` an beliebige Request-Endpunkte gesendet (und `saveAiModels()` überschreibt ohne Speichern die gespeicherte Modellliste).
- Bei fehlgeschlagenem `InstanceSettings::saveAi()` in `settings.before_save` werden `wiki.ai_endpoint`/`wiki.ai_model` dennoch durch FreeScouts `SettingsController` persistiert; außerdem enthält die `is_array($model)`-Prüfung einen PHP-8.5-Bug.
- Gespeicherte Team- und Postfach-API-Schlüssel werden bei einem Provider-Config-Wechsel (inkl. Umhängen in den neuen Settings-Modals) weiter an das neue Ziel gesendet/gespeichert, und `WikiTeamController::test()` fehlt der Mailbox-Fallback bei leerer `provider_config_id`.
- Klartext-Keys in Verbindungs- und Parameter-Arrays (u. a. `WikiAskRunner::run()`, `MailboxConnection`, `TeamAccess`, `DraftPlacement`, `CustomerShareAction`, `TeamConnection`) sind bei `zend.exception_ignore_args = Off` nicht mit `#[\SensitiveParameter]` geschützt.
- `ConfluenceProvider::createDraft()` wirft einen Fatal Error (`SimpleHtmlRenderer::render()`), `BookStackProvider::createDraft()` sendet `book_id: 0`, Docmost-Shares (`/share/…`) werden nicht erkannt, `ProviderConfigs::migrateFromLegacy()` scannt weiterhin pro Request, `WikiAskRunner` cached transiente Wiki-Suchfehler als „nichts gefunden“ und invalidiert `scope_hash` bei Provider-Wechseln nicht, `WikiAsk::sourceList()` dedupliziert noch ohne `dedupeConfigKey()`, und das Frontend hat fehlende `mailbox-id`-Weitergabe sowie Race Conditions bei Suche, Reader und Ask.

Diese verhaltens- und sicherheitsrelevanten Bugfixes werden in diesem Change gebündelt spezifiziert; reine Polish-, Übersetzungs-, Performance- und Deploy-Themen bleiben separat geplant.

## What Changes

- **Geheimnis- & Einstellungs-Härtung (`team-wiki-access`):**
  - `TeamConnection::save()`, `MailboxConnection::save()` und `WikiTeamController::test()` übernehmen einen gespeicherten Team- oder Postfach-API-Key nur bei unveränderter `provider_config_id`; beim Wechsel/Umhängen auf einen anderen Provider-Eintrag muss ein neuer Key angegeben werden. `WikiTeamController::test()` ergänzt zudem den Mailbox-Fallback bei leerer `provider_config_id`.
  - Beim Umhängen eines Teams oder Postfachs (`*`) auf eine andere Provider-Karte in `Resources/views/settings.blade.php` wird der alte Eintrag von der bisherigen Karte entfernt.
  - `#[\SensitiveParameter]` an allen Array-Parametern, die entschlüsselte `api_key`-Werte tragen (`WikiAskRunner::run`, `MailboxConnection::save`/`publicView`, `TeamAccess::searchConnections`/`readConnections`/`readFirst`/`normalizeConnectionRow`, `DraftPlacement::capability`, `CustomerShareAction::resolveForConnections`, `TeamConnection::save`/`publicView`).
  - `ProviderConfigs::migrateFromLegacy()` läuft einmalig per Guard-Option (`wiki.legacy_migrated`) statt bei jedem Request in `boot()`.
  - `WikiServiceProvider` validiert Provider-Änderungen in `settings.before_save` vor dem Schreiben (`missing_label` auch bei Updates), aggregiert Provider- und KI-Fehler statt sie zu überschreiben, verhindert bei fehlgeschlagenem `saveAi()` das Persistieren invalider `wiki.ai_*`-Werte durch FreeScout und bereinigt den `is_array($model)`-Cast-Bug.
- **Provider-Bugfixes (`knowledge-provider`):**
  - `ConfluenceProvider::createDraft()` nutzt `SimpleHtmlRenderer::fromHtml()`, `search()` escaped Backslashes in CQL und fängt leere Queries ab, WebUI-URLs vermeiden `/wiki/wiki` und fehlende Slashes.
  - `BookStackProvider::createDraft()` sendet bei `chapter:<id>` nur `chapter_id` ohne `book_id: 0`.
  - Defensive `id`-Prüfung in allen vier Providern (`read()` und `createDraft()`) gegen PHP-8.5-`Undefined array key`-Fehler.
- **Docmost-Share-Erkennung (`customer-article-share`):**
  - `WikiLink::linkOnce()` und `ShareSentMarker` erkennen neben `/s/…` auch Docmost-Pfade (`/share/…`) derselben Origin und speichern den passenden Provider statt hart `'outline'`.
- **KI-Sicherheit & Quellenzuordnung (`wiki-ask`):**
  - `WikiAiController::models()` verwendet `InstanceSettings::aiApiKey()` nur, wenn der angefragte Endpoint dem gespeicherten `InstanceSettings::aiEndpoint()` entspricht, und überschreibt `wiki.ai_models` nicht für ungespeicherte abweichende Endpoints.
  - `WikiAsk::sourceList()` nutzt `TeamAccess::dedupeConfigKey()`, damit Fußnoten `[1]`, `[2]` bei mehreren Instanzen mit kollidierenden IDs nicht auseinanderlaufen.
  - `WikiTicketController::ask()` bricht ohne Wiki-Verbindungen sofort ab (kein unnötiger LLM-Aufruf, kein leerer Cache-Eintrag).
- **Ask-Cache-Korrektheit (`wiki-ask-cache`):**
  - `WikiAskRunner::run()` speichert bei leerer Trefferliste keinen Cache-Eintrag, wenn `$search['errors']` nicht leer ist (transiente Wiki-Fehler werden nicht dauerhaft als „nichts gefunden“ gecacht).
  - `WikiAskCacheStore::scopeHashForConnections()` nimmt die effektive Provider-Konfiguration (`provider_config_id` / `provider` + `base_url`) in den `scope_hash` auf, sodass ein Provider-Wechsel am Team oder Postfach veraltete Cache-Antworten sofort trennt.
- **Eingabe-Limits, Draft-Origin & Frontend-Stabilität (`ticket-wiki-panel`):**
  - `DraftCreate::run()` liefert `base_url` im `link`-Payload für `preferredBase` nach Entwurfserstellung; `.wiki-ask-source-open` in `Public/js/module.js` übergibt `mailbox-id` zusätzlich zu `team-id`.
  - `WikiTicketController::link()` und `note()` begrenzen `collection` auf 255 Zeichen; `WikiTicketController::ask()` begrenzt die Fragenlänge und prüft Modell + entschlüsselten API-Key vor dem ersten HTTP-Call (`ai_incomplete`).
  - `Public/js/module.js` entprellt Suchfeld-Eingaben (250 ms) und schützt Suche, Modal-Reader und parallele Wiki-Ask-Requests per Sequenznummer (und `xhr.abort()` bei Suche/Reader) gegen veraltete Antworten.

## Capabilities

### New Capabilities

Keine.

### Modified Capabilities

- `team-wiki-access`: Kein stiller API-Key-Reuse über Provider-Config-Wechsel hinweg (Teams und Postfächer), sauberes Card-Umhängen im Settings-UI, Stacktrace-Schutz für alle Array-Parameter mit Klartext-Keys, einmalige Legacy-Migration sowie konsistente Fehlerbehandlung inkl. AI-Rollback beim Speichern der Wiki-Einstellungen.
- `knowledge-provider`: Funktionierende HTML-Draft-Erstellung, CQL-Escaping und URL-Normalisierung in `ConfluenceProvider`, saubere Chapter-Zuordnung in `BookStackProvider` sowie PHP-8.5-sichere Pflichtfeld-Prüfung in Provider-Antworten.
- `customer-article-share`: Erkennung von Kunden-Share-URLs über Outline (`/s/…`) hinaus für Docmost (`/share/…`) bei Link-Upgrades und `wiki_share_sends`-Markern.
- `wiki-ask`: Schutz des gespeicherten KI-API-Keys beim Laden von Modellen gegen abweichende Endpoints, kollisionsfreie Quellen-Deduplizierung über `dedupeConfigKey()` sowie Fail-Fast ohne Wiki-Verbindungen.
- `wiki-ask-cache`: Keine Persistierung von „nichts gefunden“ bei transienten Wiki-Suchfehlern sowie Provider-bewusster `scope_hash` zur Cache-Trennung bei Provider-Wechseln.
- `ticket-wiki-panel`: Origin-korrekte Links nach Entwurfserstellung und bei Mailbox-Quellenklicks, Eingabe-Validierung an `link`/`note`/`ask` sowie entprellte und race-condition-freie Suche-, Reader- und Ask-Anzeige im Frontend.

## Impact

- Betroffene PHP-Dateien: `Http/Controllers/WikiAiController.php`, `Http/Controllers/WikiTeamController.php`, `Http/Controllers/WikiTicketController.php`, `Providers/WikiServiceProvider.php`, `Entities/WikiLink.php`, `Support/TeamConnection.php`, `Support/MailboxConnection.php`, `Support/TeamAccess.php`, `Support/DraftPlacement.php`, `Support/DraftCreate.php`, `Support/CustomerShareAction.php`, `Support/ProviderConfigs.php`, `Support/ShareSentMarker.php`, `Support/WikiAsk.php`, `Support/WikiAskRunner.php`, `Support/WikiAskCacheStore.php`, `Knowledge/Confluence/ConfluenceProvider.php`, `Knowledge/BookStack/BookStackProvider.php`, `Knowledge/Outline/OutlineProvider.php`, `Knowledge/Docmost/DocmostProvider.php`.
- Betroffene Frontend-Dateien: `Public/js/module.js`, `Resources/views/settings.blade.php`.
- Tests: Erweiterung der bestehenden PHP-Testsuite unter `tests/` (`confluence_provider_test.php`, `bookstack_provider_test.php`, `docmost_provider_test.php`, `customer_share_test.php`, `team_connection_test.php`, `mailbox_connection_test.php`, `provider_configs_test.php`, `sensitive_param_test.php`, `wiki_ask_test.php`, `wiki_ask_cache_test.php`, `link_input_test.php`, `team_provider_ui_test.php`).
- Explizit außerhalb dieses OpenSpec-Changes (separat geplant): N+1-Optimierung in `WikiServiceProvider` (`settings.section_settings`/`section_params`), doppeltes `readConnections()` in `WikiTicketController::read()`, Live-Deployment-Hygiene (Ausschluss von `.git`/`.cursor`/`tests`/`openspec` und Bereinigung alter `openspec/changes/*` in `/data/Modules/Wiki`), fehlende Mailbox-i18n-Strings in `de.json`/`en.json`, Entfernen der ungenutzten `teams/index.blade.php`, hardcodiertes `"Outline"` in Fehlermeldungen und Konsolidierung von `WikiAsk::getJsonLong()`/`postJsonLong()`.
