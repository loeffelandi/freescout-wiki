# Proposal

## Why

Bisherige Wiki-Ask-Antworten liegen nur flüchtig im Browser-Speicher des aktuellen Tabs: Sobald eine zweite Frage gestellt oder die Ticket-Seite neu geladen wird, gehen frühere Antworten verloren und identische Fragen lösen erneut langsame und kostenpflichtige KI- und Wiki-Aufrufe aus. Mit einem serverseitigen Ticket-Cache und einer direkt abrufbaren Verlaufsliste bleiben generierte Antworten browser- und sitzungsübergreifend am Ticket erhalten und sofort wieder aufrufbar.

## What Changes

- **Serverseitiger Wiki-Ask-Cache pro Ticket (`wiki_ask_cache`):**
  - Speichert erfolgreiche Wiki-Ask-Antworten (`answer`, `answer_html`, `sources`, `search_query`, Frage/Ticket-Kontext) in der Datenbank je `conversation_id` sowie Team-Sichtbarkeit (`scope_hash` aus den Wiki-Team-Verbindungen des Agenten).
  - Prüft bei eingehenden Anfragen an `POST /wiki/ticket/ask`, ob für denselben normalisierten Frageschlüssel (bzw. für `from_ticket` bei derselben `thread_id`) bereits ein gültiger Cache-Eintrag existiert, und liefert diesen ohne KI-/Provider-Aufruf zurück (`cached: true`), sofern kein explizites `force: true` („Neu generieren“) gesetzt ist.
  - Ein expliziter „Neu generieren“-Aufruf (`force: true`) überschreibt den vorhandenen Cache-Eintrag am selben Schlüssel mit der neuen Antwort.
  - Fehlerantworten und fehlgeschlagene KI-Aufrufe werden **nicht** gecacht.
- **Verlauf „Bisherige Antworten“ am Ticket (`TicketPanel` + `WikiTicketController` + UI):**
  - `TicketPanel::payload()` und `POST /wiki/ticket/panel` liefern die für diesen Agenten und sein Team-Set sichtbaren gecachten Wiki-Ask-Einträge (`ask_history`) am Ticket mit.
  - Neuer Endpoint zum Entfernen eines einzelnen Verlaufseintrags (`POST /wiki/ticket/ask-history/delete`), abgesichert gegen fremde Konversationen und fremde Team-Scopes.
  - Im Tab „Fragen“ von Sidebar und Modal erscheint eine kompakte Liste **„Bisherige Antworten (N)“**; ein Klick auf einen Eintrag zeigt die gespeicherte Antwort samt Quellen sofort in Sidebar und Modal an und übernimmt bei freien Fragen den Fragetext ins Eingabefeld.
  - Bei erneuter Eingabe derselben Frage (oder erneutem Klick auf „Aus Ticket fragen“ bei unverändertem Kunden-Thread) antwortet das System sofort aus dem Cache, ohne die KI erneut aufzurufen.
- **Ticket-Bereinigung (`ticket-wiki-panel`):**
  - `WikiRetention::forgetConversationIds()` entfernt beim Löschen einer Konversation zusätzlich alle zugehörigen Zeilen in `wiki_ask_cache`.

## Capabilities

### New Capabilities

- `wiki-ask-cache`: Serverseitiges Caching und Verlaufsabruf für Wiki-Ask-Antworten am Ticket mit Team-Scope-Isolation, automatischem Cache-Treffer bei identischer Frage, explizitem Neugenerieren und löschbarer Liste „Bisherige Antworten“ in Sidebar und Modal.

### Modified Capabilities

- `ticket-wiki-panel`: Erweiterung von „Bereinigung bei gelöschtem Ticket“, sodass beim Entfernen einer Konversation auch alle zugehörigen `wiki_ask_cache`-Einträge gelöscht werden.

## Impact

- Neue Migration & Eloquent-Entity: `Database/Migrations/*_create_wiki_ask_cache.php`, `Entities/WikiAskCache.php`.
- Backend: `Http/Controllers/WikiTicketController.php`, `Http/routes.php`, `Support/TicketPanel.php`, `Support/WikiRetention.php`.
- Frontend & i18n: `Resources/views/partials/sidebar.blade.php`, `Public/js/module.js`, `Public/css/module.css`, `Resources/lang/de.json`, `Resources/lang/en.json`.
- Tests: Erweiterung von `tests/wiki_ask_test.php`, `tests/wiki_retention_test.php` und `tests/team_provider_ui_test.php` (inkl. neuer Cache-/Scope-/Retention-Tests).
