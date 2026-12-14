# Tasks

## 1. Datenmodell, Migration und Retention

- [x] 1.1 Migration `create_wiki_ask_cache` (Spalten `conversation_id`, `scope_hash`, `request_hash`, `from_ticket`, `thread_id`, `question`, `search_query`, `answer`, `answer_html`, `sources_json`, `timestamps()`, Unique-Index auf `(conversation_id, scope_hash, request_hash)`) anlegen und in der Container-DB über `php artisan module:migrate Wiki` prüfen
- [x] 1.2 Eloquent-Entity `Entities/WikiAskCache.php` mit `scopeHashForTeamIds()`, `requestHashForQuestion()`, `requestHashForTicket()`, `storeEntry()`, `findMatch()`, `historyForScope()` und `deleteForScope()` anlegen; Unit-Tests in `tests/wiki_ask_cache_test.php` (Normalisierung, Scope-Hash-Trennung, Upsert, Sortierung) grünen lassen
- [x] 1.3 `Support/WikiRetention::forgetConversationIds()` um das Löschen von `WikiAskCache` ergänzen (defensiv per `try/catch`) und einen Test in `tests/wiki_retention_test.php` ergänzen

## 2. Backend-Endpoints und Panel-Integration

- [x] 2.1 `Support/TicketPanel::payload()` (defensiv bei fehlender Tabelle) um `ask_history` im Team-Scope des Agenten erweitern und `Http/Controllers/WikiTicketController::ask()` auf Cache-Lookup (`!force`), Cache-Speicherung ausschließlich bei Erfolg sowie Rückgabe von `entry` / `cached` umstellen; in `tests/wiki_ask_test.php` prüfen, dass Cache-Hits keinen KI-Aufruf auslösen, Fehler nicht gecacht werden und `force=1` den Eintrag aktualisiert
- [x] 2.2 Route `POST /wiki/ticket/ask-history/delete` (`Http/routes.php`) und Controller-Aktion `WikiTicketController::askHistoryDelete()` mit Konversations- und `scope_hash`-Prüfung umsetzen und per Test gegen fremde Scopes/Konversationen absichern

## 3. Frontend-Verlauf „Bisherige Antworten“ in Sidebar & Modal

- [x] 3.1 `Resources/views/partials/sidebar.blade.php`, `Resources/lang/de.json` und `Resources/lang/en.json` um `data-ask-history`, `data-ask-history-delete-url`, `Previous answers` / `Remove from history` und `#wiki-ask-history` erweitern
- [x] 3.2 `Public/js/module.js` und `Public/css/module.css` um die gemeinsame Verlaufsliste „Bisherige Antworten“ in Sidebar (`#wiki-ask-history`) und Modal (`.wiki-modal-ask-history`), sofortiges clientseitiges Umschalten bei Cache-Treffer, Klick-Wiederherstellung inkl. Fragetext, explizites `force: true` beim „Neu generieren“ und Einzel-Löschen via `ask-history/delete` ergänzen; UI-Assertions in `tests/team_provider_ui_test.php` grün prüfen

## 4. Integration & Abschlussprüfung

- [x] 4.1 Gesamte Testsuite `tests/run.sh` (inkl. `php -l` auf allen geänderten PHP-Dateien), `php artisan module:migrate Wiki` und `php artisan freescout:clear-cache` im Container fehlerfrei durchlaufen lassen
