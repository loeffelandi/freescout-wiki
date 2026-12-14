# Tasks

## 1. Geheimnis- & Einstellungs-Härtung (Teams, Postfächer, Settings)

- [ ] 1.1 In `Support/TeamConnection.php` (`save()`, inkl. Nutzung durch `MailboxConnection::save()`) und `Http/Controllers/WikiTeamController.php` (`test()`) das Wiederverwenden des gespeicherten API-Keys auf eine unveränderte `provider_config_id` beschränken, in `test()` den fehlenden `mailbox_id`-Fallback bei leerer `provider_config_id` ergänzen und in `tests/team_connection_test.php` sowie `tests/mailbox_connection_test.php` verifizieren
- [ ] 1.2 In `Resources/views/settings.blade.php` (`upsertTeamRow`, `upsertMailboxRow`) beim Umhängen eines Teams oder Postfachs auf eine andere Provider-Karte die bisherige Zeile von der alten Karte entfernen (inkl. Empty-State-Wiederherstellung) und per UI-Test in `tests/team_provider_ui_test.php` absichern
- [ ] 1.3 `#[\SensitiveParameter]` an allen Array-Parametern mit Klartext-Keys ergänzen (`Support/WikiAskRunner.php`, `Support/MailboxConnection.php`, `Support/TeamAccess.php`, `Support/DraftPlacement.php`, `Support/CustomerShareAction.php`, `Support/TeamConnection.php`) und in `tests/sensitive_param_test.php` bei `zend.exception_ignore_args=0` verifizieren
- [ ] 1.4 In `Support/ProviderConfigs.php` (`migrateFromLegacy()`) und `Providers/WikiServiceProvider.php` (`boot()`) eine einmalige Guard-Option (`wiki.legacy_migrated`) einführen und in `tests/provider_configs_test.php` verifizieren, dass nach abgeschlossener Migration kein erneuter Team-Scan erfolgt
- [ ] 1.5 In `Providers/WikiServiceProvider.php` (`settings.before_save`) Provider-Updates/-Neuanlagen vor dem Schreiben vollständig validieren (`missing_label` auch bei Updates), den `is_array($model)`-Cast-Bug beheben, bei fehlgeschlagenem `InstanceSettings::saveAi()` die `wiki.ai_*`-Felder aus `$incoming` entfernen (kein halbfertiges Persistieren durch FreeScout) und Provider- + KI-Fehler aggregieren; in `tests/provider_configs_test.php` und `tests/instance_settings_test.php` absichern

## 2. Provider-Bugfixes (Confluence, BookStack, PHP 8.5)

- [ ] 2.1 In `Knowledge/Confluence/ConfluenceProvider.php` `SimpleHtmlRenderer::render()` auf `SimpleHtmlRenderer::fromHtml()` korrigieren, in `search()` Backslashes escapen und leere Queries abfangen sowie WebUI-URLs ohne doppeltes `/wiki/wiki` bzw. fehlenden Slash bilden; alle Fälle in `tests/confluence_provider_test.php` (inkl. `content_format => 'html'`) verifizieren
- [ ] 2.2 In `Knowledge/BookStack/BookStackProvider.php` (`createDraft()`) bei `chapter:<id>` ausschließlich `chapter_id` ohne `book_id: 0` senden und in `tests/bookstack_provider_test.php` gegen das aufgezeichnete POST-Payload verifizieren
- [ ] 2.3 In `OutlineProvider`, `DocmostProvider`, `BookStackProvider` und `ConfluenceProvider` (`read()` und `createDraft()`) fehlende `id`-Felder defensiv als Fehler zurückgeben und in den jeweiligen Provider-Tests sicherstellen, dass HTTP-200-Antworten ohne `id` unter PHP 8.5 keinen `Undefined array key`-Fehler auslösen

## 3. Docmost-Share-Erkennung

- [ ] 3.1 Gemeinsame Share-URL-Prüfung für Outline (`/s/…`) und Docmost (`/share/…`) ergänzen und in `Entities/WikiLink.php` (`linkOnce()`) sowie `Support/ShareSentMarker.php` (`baseUrlsForConversation()` inkl. Postfach-Verbindungen + `extractCandidates()`) nutzen, inkl. passendem Provider statt hartem `'outline'`; in `tests/customer_share_test.php` für Outline-, Docmost- und fremde URLs verifizieren

## 4. Wiki-Ask-Sicherheit, Quellen & Cache-Korrektheit

- [ ] 4.1 In `Http/Controllers/WikiAiController.php` (`models()`) den gespeicherten `InstanceSettings::aiApiKey()` nur bei Übereinstimmung des normalisierten `$endpoint` mit `InstanceSettings::aiEndpoint()` wiederverwenden und `InstanceSettings::saveAiModels()` nicht für ungespeicherte abweichende Endpoints aufrufen; mit Unit-Tests in `tests/wiki_ask_test.php` (oder neuem `tests/wiki_ai_controller_test.php`) verifizieren
- [ ] 4.2 In `Support/WikiAsk.php` (`sourceList()`) die Deduplizierung auf `TeamAccess::dedupeConfigKey()` umstellen und in `tests/wiki_ask_test.php` mit zwei Instanzen derselben numerischen Dokument-ID prüfen, dass `[1]`/`[2]` synchron bleiben
- [ ] 4.3 In `Http/Controllers/WikiTicketController.php` (`ask()`) bei leeren Wiki-Verbindungen sofort abbrechen (kein KI-Aufruf, kein leerer Cache-Eintrag), `question` längenbegrenzen und `ai_model` + `ai_api_key` vor dem ersten HTTP-Call prüfen (`ai_incomplete`); in `tests/wiki_ask_test.php` und `tests/wiki_ask_cache_test.php` absichern
- [ ] 4.4 In `Support/WikiAskRunner.php` (`run()`) bei leerer Trefferliste mit `$search['errors']` keinen Cache-Eintrag schreiben und in `Support/WikiAskCacheStore.php` (`scopeHashForConnections()`) `TeamAccess::dedupeConfigKey()` in den `scope_hash` aufnehmen; beide Fälle in `tests/wiki_ask_cache_test.php` verifizieren

## 5. Ticket-Input, Draft-Origin & Frontend-Stabilität

- [ ] 5.1 In `Http/Controllers/WikiTicketController.php` (`link()`, `note()`) `collection` auf 255 Zeichen begrenzen und in `Support/DraftCreate.php` (`run()`) `base_url` im `link`-Payload mitliefern; in `tests/link_input_test.php` verifizieren
- [ ] 5.2 In `Public/js/module.js` in `.wiki-ask-source-open` `'mailbox-id'` übergeben, nach Entwurfserstellung `preferredBase` (`data.link.base_url`) nutzen, Suchfeld-Eingaben mit 250 ms entprellen und `runSearch()`, `loadDocumentIntoModal()` sowie `submitAskRequest()` per Sequenznummer (und `xhr.abort()` mit ignorierter `abort`-Meldung für Suche/Reader) gegen Race Conditions absichern; Syntaxcheck und `tests/team_provider_ui_test.php` prüfen

## 6. Gesamtverifikation

- [ ] 6.1 Komplette Testsuite `bash tests/run.sh` im `freescout-app`-Container (PHP 8.5) ausführen und sicherstellen, dass alle Tests ohne Warnungen bestehen

## Workflow follow-up

- Nach abgeschlossener Implementierung und Review `openspec archive p2-7-review-bugfixes` (und ggf. `p2-8-mailbox-attachment`) ausführen.
