# Design

## Context

Siehe `proposal.md` für Motivation und Scope. Das Wiki-Modul läuft in FreeScout unter PHP 8.5 (`zend.exception_ignore_args = Off`, PHP-Warnungen werden zu `ErrorException`/HTTP 500) mit benannten Provider-Einträgen (`wiki.provider_configs`), Team- und Postfach-Anbindungen (`p2-8-mailbox-attachment`), modal- und sidebar-basiertem Wiki-Ask samt serverseitigem Cache (`p2-8-wiki-ask-cache`) und der neu aufgebauten Settings-Oberfläche (`WikiAiController`, `WikiSettingsAjaxController`). Die Unit-Tests laufen über `bash tests/run.sh` (im `freescout-app`-Container mit PHP 8.5).

## Goals / Non-Goals

**Goals:**
- Kritische Sicherheits-, Stabilitäts-, Cache- und Multi-Instanz-Bugs rückwärtskompatibel schließen.
- Keine Datenbank-Schema-Änderungen erforderlich (`wiki_links`, `wiki_search_cache`, `wiki_share_sends`, `wiki_ask_cache` und `options` bleiben unverändert).
- Jede Verhaltensänderung mit deterministischen PHP-Tests absichern (ohne Live-Wiki- oder Live-LLM-Abhängigkeit).

**Non-Goals:**
- Keine Änderung am `KnowledgeProvider`-Interface-Signaturvertrag für bestehende Methoden außer rückwärtskompatibler Erweiterung von Hilfsmethoden.
- Keine N+1-Umbauten in `WikiServiceProvider`, keine i18n-Nachpflege, kein `WikiAsk`-cURL-Refactoring und keine Änderungen an der Live-Deploy-Pipeline (separat geplant).

## Decisions

### 1. Kein stiller API-Key-Reuse über Provider-Wechsel (Teams, Postfächer, AI-Model-Loader)
- **Teams & Postfächer:** In `TeamConnection::save()` (wird auch von `MailboxConnection::save()` verwendet) und `WikiTeamController::test()` wird der gespeicherte `$existing['api_key']` nur dann wiederverwendet, wenn `$existing['provider_config_id'] !== ''` und `$existing['provider_config_id'] === $configId` (bzw. bei noch unmigrierten Legacy-Teams identische `type` + `base_url`). Bei leerem oder maskiertem (`****`) Key-Feld und geänderter `provider_config_id` bricht der Vorgang mit Fehler ab (`incomplete` / fehlender Key). Zusätzlich löst `WikiTeamController::test()` bei leerer `provider_config_id` neben `$teamId` auch `$mailboxId` als Fallback auf.
- **Settings-UI Card-Sync:** Nach erfolgreichem `saveTeam` / `saveMailbox` in `Resources/views/settings.blade.php` entfernt `upsertTeamRow` / `upsertMailboxRow` eventuell vorhandene Zeilen derselben `team_id` / `mailbox_id` auf **anderen** `.wiki-provider-card`-Elementen (und blendet dort ggf. den Empty-State wieder ein).
- **AI-Model-Loader (`WikiAiController::models()`):** Der gespeicherte `InstanceSettings::aiApiKey()` wird nur als Fallback geladen, wenn der angefragte `$endpoint` normalisiert (getrimmt, ohne abschließende `/`, kleingeschriebene Origin) mit `InstanceSettings::aiEndpoint()` übereinstimmt. `InstanceSettings::saveAiModels()` wird nur dann als Seiteneffekt aufgerufen, wenn `$endpoint` ebenfalls dem gespeicherten `InstanceSettings::aiEndpoint()` entspricht (sonst liefert `models()` die Liste nur an das UI zurück, bis der Admin speichert).

### 2. `#[\SensitiveParameter]` an allen Array-Parametern mit Klartext-Keys
- **Entscheidung:** `#[\SensitiveParameter]` direkt an allen Parametern, die entschlüsselte Wiki- oder KI-API-Keys in Arrays transportieren:
  - `Support/WikiAskRunner.php`: `run(..., #[\SensitiveParameter] array $params, ...)`
  - `Support/MailboxConnection.php`: `save($mailbox, #[\SensitiveParameter] array $data)`, `publicView(#[\SensitiveParameter] $connection)`
  - `Support/TeamAccess.php`: `searchConnections(#[\SensitiveParameter] array $connections, ...)`, `readConnections(..., #[\SensitiveParameter] $connections = null)`, `readFirst(..., #[\SensitiveParameter] $connections = null)`, `normalizeConnectionRow(#[\SensitiveParameter] array $connection, ...)`
  - `Support/DraftPlacement.php`: `capability(#[\SensitiveParameter] array $connection, ...)`
  - `Support/CustomerShareAction.php`: `resolveForConnections(#[\SensitiveParameter] array $connections, ...)`
  - `Support/TeamConnection.php`: `save($team, #[\SensitiveParameter] array $data)`, `publicView(#[\SensitiveParameter] $connection)`

### 3. Einmalige Legacy-Migration ohne Pro-Request-Team-Scan
- **Entscheidung:** `ProviderConfigs::migrateFromLegacy()` prüft vor `\Team::getTeams()` ein Guard-Flag `Option::get('wiki.legacy_migrated', '') === '1'` (überspringbar bei injiziertem `$teamsLoader` in Unit-Tests). Sobald `ProviderConfigs::all()` befüllt ist und kein Team mehr ohne `provider_config_id` existiert (oder keine gültige `wiki.base_url` vorliegt), setzt die Methode `wiki.legacy_migrated = '1'`.

### 4. Atomare Vorab-Validierung & AI-Rollback in `settings.before_save`
- **Entscheidung:**
  - In `Providers/WikiServiceProvider.php` werden alle Provider-Updates und -Neuanlagen zuerst vollständig validiert (inkl. `missing_label`, `invalid_base_url`, `unknown_type`), bevor `ProviderConfigs` mutiert wird.
  - `is_array($rawModel)` wird **vor** dem `(string)`-Cast auf `$incoming['wiki.ai_model']` geprüft, sodass ein Array-Input keinen PHP-8.5-`Array to string conversion`-Fehler erzeugt.
  - Schlägt `InstanceSettings::saveAi()` fehl, entfernt `settings.before_save` `wiki.ai_endpoint`, `wiki.ai_model`, `wiki.ai_provider` und `wiki.ai_system_prompt` aus `$incoming` (bzw. setzt sie auf die bisher gespeicherten Werte), damit FreeScouts nachfolgendes `SettingsController::save()` keine invaliden KI-Optionen persistiert.
  - Fehler aus Provider-Configs und `saveAi()` werden in einer Liste gesammelt und gemeinsam als `flash_error` geflasht, statt sich gegenseitig zu überschreiben.

### 5. Provider-Bugfixes (Confluence, BookStack, PHP 8.5)
- **Confluence:** `SimpleHtmlRenderer::fromHtml($rawText)` statt `SimpleHtmlRenderer::render($rawText)`; in `search()` zuerst `trim()` + leere Query direkt als `['hits' => [], 'error' => null]` abfangen, dann `\` und `"` im CQL-Literal absichern; WebUI-Join über Hilfsmethode `webuiUrl($baseUrl, $webui)` gegen doppeltes `/wiki/wiki` und fehlenden führenden `/`.
- **BookStack:** Bei `chapter:<id>` in `createDraft()` nur `'chapter_id' => $chapterId` senden (kein `book_id: 0`).
- **PHP-8.5-Defensive-Checks:** In `read()` und `createDraft()` aller vier Provider (`Outline`, `Docmost`, `BookStack`, `Confluence`) vor `(string) $doc['id']` explizit `empty($doc['id'])` prüfen und bei Fehlen `['error' => 'read_failed']` / `['error' => 'create_failed']` zurückgeben.

### 6. Provider-agnostische Share-Pfad-Erkennung (Outline + Docmost)
- **Entscheidung:** Gemeinsame Hilfsmethode (z. B. Regex `#/(?:s|share)/[A-Za-z0-9_-]+(?:\?.*)?$#i`) in `WikiLink::linkOnce()` und `ShareSentMarker::extractCandidates()`. `ShareSentMarker::baseUrlsForConversation()` liefert eine Map `base_url => provider_type` (aus allen Team- und Postfach-Verbindungen des Tickets), sodass direkt eingefügte Share-URLs ohne `wiki_links`-Zeile mit dem tatsächlichen Provider-Typ (`docmost` oder `outline`) statt hart `'outline'` gespeichert werden.

### 7. Wiki-Ask-Korrektheit & Cache-Integrität (`WikiAsk`, `WikiAskRunner`, `WikiAskCacheStore`)
- **`WikiAsk::sourceList()`:** Deduplizierung über `TeamAccess::dedupeConfigKey($hit).':'.$id` statt `$provider.':'.$id`, konsistent mit `TeamAccess::searchConnections()` und `TicketPanel::payload()`, sodass Quellen-Indizes `[1]`, `[2]` nicht von `hitContext()` abweichen.
- **Fail-Fast ohne Wiki-Verbindungen:** `WikiTicketController::ask()` prüft vor `WikiAskRunner::run()`, ob `$connections` leer ist, und liefert sofort eine reguläre Meldung ohne KI-Aufruf und ohne Cache-Write.
- **Keine Cache-Speicherung bei Suchfehlern:** In `WikiAskRunner::run()` wird bei leerer Trefferliste (`!$hits`) geprüft, ob `!empty($search['errors'])` (oder ein dediziertes Fehlerflag aus `$searchFn` vorliegt). Traten Wiki-Suchfehler auf, wird das Ergebnis **nicht** in `WikiAskCacheStore::storeEntry()` gespeichert.
- **Provider-bewusster `scope_hash`:** `WikiAskCacheStore::scopeHashForConnections()` kodiert pro Verbindung neben `t:<team_id>` / `m:<mailbox_id>` auch `TeamAccess::dedupeConfigKey($connection)` (also `provider_config_id` bzw. `provider|base_url`). Damit werden Cache-Einträge beim Wechsel der Provider-Konfiguration sofort sauber getrennt.

### 8. Input-Limits, Draft-Origin, Mailbox-Quellen & Frontend-Race-Conditions
- **Controller & Draft:** `WikiTicketController::link()` und `note()` normalisieren `collection` per gemeinsamem Helper (`trim` + `mb_substr(..., 0, 255)`). `WikiTicketController::ask()` kappt `$question` auf 2000 Zeichen und prüft `$model !== '' && $apiKey !== ''` vor `WikiAskRunner::run()` (`error: 'ai_incomplete'`). `DraftCreate::run()` ergänzt `'base_url' => $baseUrl` im zurückgegebenen `link`-Payload.
- **Frontend (`Public/js/module.js`):**
  - `.wiki-ask-source-open` übergibt `'mailbox-id': $a.attr('data-mailbox-id') || 0` an `hitFromAttrs()`.
  - Draft-Abschluss übergibt `data.link.base_url || ''` als `preferredBase` an `absoluteOutlineUrl()`.
  - `searchDebounceTimer` (250 ms) im `input`-Handler (bei leerem String sofortiger Reset ohne Wartezeit).
  - Monotone Sequenznummern `searchSeq` (inkl. `activeSearchXhr.abort()`), `readSeq` (inkl. `activeReadXhr.abort()`) und `askSeq`: Callbacks ignorieren veraltete Antworten (`seq !== currentSeq`); `statusText === 'abort'` löst keine Fehleranzeige aus.

## Risks / Trade-offs

- **[Risk] Bestehender Team-/Postfach-Config-Wechsel oder KI-Preset-Wechsel erfordert neue Key-Eingabe** → Gewolltes Sicherheitsverhalten; klare Fehlermeldung erklärt, dass für das neue Ziel ein eigener Schlüssel nötig ist.
- **[Risk] Erweiterung von `scopeHashForConnections()` ändert den Hash bestehender `wiki_ask_cache`-Einträge** → Einmaliges Cache-Miss auf bestehenden Tickets nach dem Update (einfaches Neugenerieren bei Bedarf); keine Datenkorruption, da alte Einträge über `PRUNE_LIMIT` / bestehende Tabelle unkritisch bleiben.
- **[Risk] `xhr.abort()` feuert in jQuery `.fail()` mit `statusText === 'abort'`** → In den `.fail()`-Handlern explizit ignorieren, damit kein kurzes „Error“-Flackern beim Tippen oder Artikelwechsel entsteht.

## Migration Plan

- Keine DB-Migration erforderlich.
- Bei Upgrade setzt der erste Request nach abgeschlossener Legacy-Prüfung automatisch `Option::set('wiki.legacy_migrated', '1')`.
- Rollback durch Zurückspielen des vorherigen Modul-Stands und `php artisan freescout:clear-cache` als `nginx` jederzeit möglich.
