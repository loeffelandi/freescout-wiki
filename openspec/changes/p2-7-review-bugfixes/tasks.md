# Tasks

## 1. Geheimnis- & Einstellungs-Härtung

- [ ] 1.1 In `Support/TeamConnection.php` (`save()`) und `Http/Controllers/WikiTeamController.php` (`test()`) das Wiederverwenden des gespeicherten API-Keys auf eine unveränderte `provider_config_id` beschränken und in `tests/team_connection_test.php` verifizieren, dass ein Config-Wechsel ohne neuen Key abgelehnt wird
- [ ] 1.2 `#[\SensitiveParameter]` an den Verbindungs-Array-Parametern in `Support/DraftPlacement.php` (`capability`), `Support/CustomerShareAction.php` (`resolveForConnections`) und `Support/TeamConnection.php` (`save`, `publicView`) ergänzen und in `tests/sensitive_param_test.php` prüfen, dass Exception-Traces bei `zend.exception_ignore_args=0` keine Klartext-Keys enthalten
- [ ] 1.3 In `Support/ProviderConfigs.php` (`migrateFromLegacy()`) und `Providers/WikiServiceProvider.php` (`boot()`) eine einmalige Guard-Option (`wiki.legacy_migrated`) einführen und in `tests/provider_configs_test.php` verifizieren, dass ein zweiter Aufruf nach Abschluss keinen Team-Loader mehr aufruft
- [ ] 1.4 In `Providers/WikiServiceProvider.php` (`settings.before_save`) Provider-Deletes/-Updates/-Neuanlagen vor dem Schreiben vollständig validieren (`missing_label` auch bei Updates) und Provider- + KI-Fehlermeldungen aggregieren statt zu überschreiben; per Test in `tests/provider_configs_test.php` und `tests/instance_settings_test.php` absichern

## 2. Provider-Bugfixes (Confluence, BookStack, PHP 8.5)

- [ ] 2.1 In `Knowledge/Confluence/ConfluenceProvider.php` `SimpleHtmlRenderer::render()` auf `SimpleHtmlRenderer::fromHtml()` korrigieren, in `search()` Backslashes escapen und leere Queries abfangen sowie WebUI-URLs ohne doppeltes `/wiki/wiki` bzw. fehlenden Slash bilden; alle drei Fälle in `tests/confluence_provider_test.php` (inkl. `content_format => 'html'`) verifizieren
- [ ] 2.2 In `Knowledge/BookStack/BookStackProvider.php` (`createDraft()`) bei `chapter:<id>` ausschließlich `chapter_id` ohne `book_id: 0` senden und in `tests/bookstack_provider_test.php` gegen das aufgezeichnete POST-Payload verifizieren
- [ ] 2.3 In `OutlineProvider`, `DocmostProvider`, `BookStackProvider` und `ConfluenceProvider` (`read()` und `createDraft()`) fehlende `id`-Felder defensiv als Fehler zurückgeben und in den jeweiligen Provider-Tests sicherstellen, dass HTTP-200-Antworten ohne `id` unter PHP 8.5 keinen `Undefined array key`-Fehler auslösen

## 3. Docmost-Share-Erkennung

- [ ] 3.1 Gemeinsame Share-URL-Prüfung für Outline (`/s/…`) und Docmost (`/share/…`) ergänzen und in `Entities/WikiLink.php` (`linkOnce()`) sowie `Support/ShareSentMarker.php` (`baseUrlsForConversation()` + `extractCandidates()`) nutzen, inkl. passendem Provider statt hartem `'outline'`; in `tests/customer_share_test.php` für Outline-, Docmost- und fremde URLs verifizieren

## 4. Multi-Instanz-, Input- & Frontend-Stabilität

- [ ] 4.1 In `Support/TeamAccess.php` (`readFirst()`) die erfolgreiche `base_url` und `team_id` mit zurückgeben und in `Http/Controllers/WikiTicketController.php` (`read()`) verwenden (ohne dreifaches `readConnections()`), sowie in `tests/team_access_test.php` mit zwei unterschiedlichen Basis-URLs verifizieren
- [ ] 4.2 In `Support/InboundSearch.php` (`handle()`) `base_url` und `provider_config_id` in gecachten Treffern speichern, in `Support/TeamAccess.php`, `Support/TicketPanel.php` und `Support/WikiAsk.php` die Treffer-Deduplizierung um `base_url` erweitern und in `Support/TicketPanel.php` (`draftCapabilities()`) `$full['provider']` in den Cache-Key aufnehmen; per Unit-Tests in `tests/team_access_test.php` und `tests/wiki_ask_test.php` verifizieren
- [ ] 4.3 In `Http/Controllers/WikiTicketController.php` (`link()`, `note()`, `ask()`) und `Support/DraftCreate.php` `collection` auf 255 Zeichen begrenzen, `base_url` im Draft-Link-Payload mitliefern, `question` in `ask()` längenbegrenzen und `ai_model` + `ai_api_key` vor dem ersten HTTP-Call prüfen (`ai_incomplete`); in `tests/link_input_test.php` und `tests/wiki_ask_test.php` verifizieren
- [ ] 4.4 In `Public/js/module.js` `team_id` bei `.wiki-link` und `preferredBase` nach Entwurfserstellung übergeben, Suchfeld-Eingaben mit 250 ms entprellen und sowohl `runSearch()` als auch `loadDocumentIntoModal()` per Sequenznummer + `xhr.abort()` (mit ignorierter `abort`-Fehlermeldung) gegen Race Conditions absichern; Syntax per `node --check Public/js/module.js` (oder JS-Check) und `tests/team_provider_ui_test.php` prüfen

## 5. Gesamtverifikation

- [ ] 5.1 Komplette Testsuite `bash tests/run.sh` (lokal und im `freescout-app`-Container mit PHP 8.5) ausführen und sicherstellen, dass alle Checks ohne Warnungen bestehen

## Workflow follow-up

- Nach abgeschlossener Implementierung und Review `openspec archive p2-7-review-bugfixes` (sowie ggf. die bereits vollständigen Changes `p1-5-wiki-ask`, `p2-5-beta-providers`, `p2-6-named-providers`) ausführen.
