# Design

## Context

Siehe `proposal.md` für Motivation und Scope. Das Wiki-Modul läuft in FreeScout unter PHP 8.5 (`zend.exception_ignore_args = Off`, PHP-Warnungen werden zu `ErrorException`/HTTP 500) mit benannten Provider-Einträgen (`wiki.provider_configs`) und mehreren Teams pro Agent. Die bestehenden Unit-Tests laufen standalone ohne FreeScout-Container über `bash tests/run.sh`.

## Goals / Non-Goals

**Goals:**
- Kritische Sicherheits-, Stabilitäts- und Multi-Instanz-Bugs rückwärtskompatibel schließen.
- Keine Datenbank-Schema-Änderungen erforderlich (bestehende Tabellen `wiki_links`, `wiki_search_cache`, `wiki_share_sends` und `options` bleiben unverändert).
- Jede Verhaltensänderung mit deterministischen PHP-Tests absichern (ohne Live-Wiki-Abhängigkeit).

**Non-Goals:**
- Keine Änderung am `KnowledgeProvider`-Interface-Signaturvertrag für bestehende Methoden außer rückwärtskompatibler Erweiterung von Hilfsmethoden.
- Kein Umbau von `OutlineRenderer`, keine i18n-Nachpflege und keine Änderungen an der Live-Deploy-Pipeline (separat geplant).

## Decisions

### 1. Kein stiller API-Key-Reuse über `provider_config_id`-Wechsel
- **Entscheidung:** In `TeamConnection::save()` und `WikiTeamController::test()` wird der gespeicherte `$existing['api_key']` nur dann wiederverwendet, wenn `$existing['provider_config_id'] !== ''` und `$existing['provider_config_id'] === $configId` (bzw. bei noch unmigrierten Legacy-Teams identische `type` + `base_url`). Bei leerem oder maskiertem (`****`) Key-Feld und geänderter `provider_config_id` wird der Aufruf mit einem Fehler (`incomplete` / fehlender Key) abgewiesen.
- **Alternative:** Nur Warnung im UI. Verworfen, weil clientseitige Warnungen direkte Requests und versehentliche Klicks auf „Verbindung testen“ nicht verhindern.

### 2. `#[\SensitiveParameter]` an Array-Parametern mit Klartext-Keys
- **Entscheidung:** `#[\SensitiveParameter]` direkt an `$connection` / `$connections` / `$data` in `DraftPlacement::capability()`, `CustomerShareAction::resolveForConnections()`, `TeamConnection::save()` und `TeamConnection::publicView()`.
- **Alternative:** Globales `zend.exception_ignore_args = On` in `php-conf`. Verworfen als alleinige Maßnahme, weil das Modul in beliebigen FreeScout-Installationen (inkl. fremder Container mit `Off`) sicher bleiben muss.

### 3. Einmalige Legacy-Migration ohne Pro-Request-Overhead
- **Entscheidung:** `ProviderConfigs::migrateFromLegacy()` prüft vor `\Team::getTeams()` ein Guard-Flag `Option::get('wiki.legacy_migrated', '') === '1'` (überspringbar bei injiziertem `$teamsLoader` in Unit-Tests). Ist `ProviderConfigs::all()` bereits befüllt und kein Team mehr ohne `provider_config_id`, oder existiert keine gültige `wiki.base_url`, setzt die Methode `wiki.legacy_migrated = '1'`.
- **Alternative:** Eigene Laravel-Migration. Verworfen, weil `TeamConnection::get()` bereits in Bestandsinstanzen läuft und `boot()` einen sauberen Auto-Upgrade-Pfad bietet, sofern er nach dem ersten Durchlauf per Option-Flag in O(1) aussteigt (FreeScout hält `options` im Cache).

### 4. Vorab-Validierung und Fehler-Aggregation in `settings.before_save`
- **Entscheidung:** In `WikiServiceProvider` werden alle Delete-, Update- und New-Einträge zuerst vollständig validiert (inkl. `missing_label`, `invalid_base_url`, `unknown_type`, `in_use`), bevor `ProviderConfigs` mutiert wird. Erst wenn alle Prüfungen bestehen, wird gespeichert. Fehler aus Provider-Configs und `InstanceSettings::saveAi()` werden in einer Liste gesammelt und gemeinsam als `flash_error` geflasht, statt sich gegenseitig zu überschreiben.
- **Alternative:** Validierung rein über Laravel `validator_rules`. Verworfen, weil `in_use`-Checks gegen Team-Metas und Cross-Field-Checks zwischen Delete-Checkboxen und Zeilen-Updates im Hook deutlich klarer abbildbar sind.

### 5. Multi-Instance `base_url`-Propagation & kollisionsfreie Deduplizierung
- **Entscheidung:**
  - `TeamAccess::readFirst()` nimmt den bestehenden Rückgabewert des Providers und ergänzt ihn im Erfolgsfall um `'base_url' => $url` und `'team_id' => (int) $connection['team_id']` (und `WikiTicketController::read()` ruft `readFirst()` einmalig auf, ohne doppeltes `readConnections()`).
  - `InboundSearch::handle()` ergänzt jeden gespeicherten Treffer um `'base_url' => $baseUrl` und `'provider_config_id' => (string) $connection['provider_config_id']`.
  - Deduplizierungs-Keys in `TeamAccess::search()`, `TicketPanel::payload()` und `WikiAsk::sourceList()` nutzen `($hit['base_url'] ?? '') . '|' . $provider . ':' . $id`.
  - `Public/js/module.js` übergibt `team_id: doc.team_id || 0` in `.wiki-link` und `data.link.base_url || ''` an `absoluteOutlineUrl()` im Draft-Abschluss (`DraftCreate::run()` liefert `base_url` im `link`-Payload mit).
  - `TicketPanel::draftCapabilities()` ergänzt `$full['provider']` im `md5(...)`-Teil des Cache-Keys.

### 6. Provider-Bugfixes (Confluence, BookStack, PHP 8.5)
- **Confluence:** `SimpleHtmlRenderer::fromHtml($rawText)` statt `SimpleHtmlRenderer::render($rawText)`; in `search()` zuerst `trim()` + leere Query direkt als `['hits' => [], 'error' => null]` abfangen, dann `\` und `"` aus dem CQL-Literal entfernen/escapen; WebUI-Join über Hilfsmethode `webuiUrl($baseUrl, $webui)` die doppelte Pfadpräfixe (z. B. `/wiki` am Ende von `$baseUrl` + `/wiki/...` am Anfang von `$webui`) vermeidet und einen fehlenden führenden `/` ergänzt.
- **BookStack:** Bei `chapter:<id>` in `createDraft()` nur `'chapter_id' => $chapterId` senden (BookStack bestimmt das Buch aus dem Kapitel und lehnt `book_id: 0` ab).
- **PHP-8.5-Defensive-Checks:** In `read()` und `createDraft()` aller Provider (`Outline`, `Docmost`, `BookStack`, `Confluence`) vor `(string) $doc['id']` explizit `empty($doc['id'])` prüfen und bei Fehlen `['error' => 'read_failed']` / `['error' => 'create_failed']` zurückgeben.

### 7. Provider-agnostische Share-Pfad-Erkennung (Outline + Docmost)
- **Entscheidung:** Gemeinsame Hilfsmethode (z. B. `CustomerShare::isShareUrl($url)` oder Regex `#/(?:s|share)/[A-Za-z0-9_-]+(?:\?.*)?$#i`) in `WikiLink::linkOnce()` und `ShareSentMarker::extractCandidates()`. `ShareSentMarker::baseUrlsForConversation()` liefert eine Map `base_url => provider_type` statt nur URL-Strings, sodass direkt eingefügte Share-URLs ohne `wiki_links`-Zeile mit dem tatsächlichen Provider-Typ der zugehörigen Team-Config (z. B. `docmost` oder `outline`) statt hart `'outline'` gespeichert werden.

### 8. Input-Limits, KI-Precheck und Frontend-Debounce / Request-Ordering
- **Controller:** `WikiTicketController::link()` und `note()` normalisieren `collection` über einen gemeinsamen Helper (trim + `mb_substr(..., 0, 255)`). `WikiTicketController::ask()` kappt `$question` auf ein klares Limit (z. B. 2000 Zeichen) und prüft `$model !== '' && $apiKey !== ''` vor `WikiAsk::rewriteQuery()` (`error: 'ai_incomplete'`).
- **Frontend (`Public/js/module.js`):**
  - `searchDebounceTimer` (250 ms) im `input`-Handler (bei leerem String sofortiger Reset auf gespeicherte Treffer ohne Wartezeit).
  - Monotone Sequenznummern `searchSeq` (inkl. `activeSearchXhr.abort()`) und `readSeq` (inkl. `activeReadXhr.abort()`): Callbacks verwerfen Antworten, deren Sequenznummer kleiner als der aktuelle Zähler ist; `abort` triggert keine Fehleranzeige.

## Risks / Trade-offs

- **[Risk] Bestehender Team-Config-Wechsel erfordert neue Key-Eingabe** → Gewolltes Sicherheitsverhalten; klare Fehlermeldung erklärt dem Admin, dass für den neuen Provider-Eintrag ein neuer Schlüssel nötig ist.
- **[Risk] `wiki.legacy_migrated = '1'` könnte bei später manuell nachgepflegter `wiki.base_url` nicht erneut migrieren** → `wiki.base_url` ist bereits aus dem Settings-Formular entfernt; bestehende Instanzen werden beim ersten Request sauber migriert. Für Unit-Tests bleibt `migrateFromLegacy()` über injizierte Loader jederzeit unabhängig testbar.
- **[Risk] `xhr.abort()` feuert in jQuery `.fail()` mit `statusText === 'abort'`** → In den `.fail()`-Handlern `statusText === 'abort'` explizit ignorieren, damit kein kurzes „Error“-Flackern beim schnellen Tippen oder Artikelwechsel entsteht.

## Migration Plan

- Keine DB-Migration erforderlich.
- Bei Upgrade setzt der erste Request nach abgeschlossener Legacy-Prüfung automatisch `Option::set('wiki.legacy_migrated', '1')`.
- Rollback ist durch einfaches Zurückspielen des vorherigen Modul-Stands und Cache-Clear (`php artisan freescout:clear-cache` als `nginx`) jederzeit möglich.
