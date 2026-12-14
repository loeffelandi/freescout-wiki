# Design

## Context

Siehe [proposal.md](proposal.md) und die Spezifikationen unter [specs/wiki-ask-cache/spec.md](specs/wiki-ask-cache/spec.md) sowie [specs/ticket-wiki-panel/spec.md](specs/ticket-wiki-panel/spec.md).
Im Modul existiert bereits ein ticketgebundenes Cache- und Retention-Muster über `Entities/WikiSearchCache.php` (`wiki_search_cache`) und `Support/WikiRetention::forgetConversationIds()`. Wiki-Ask-Anfragen laufen über `POST /wiki/ticket/ask` (`WikiTicketController::ask`) und erhalten ihre Suchergebnisse ausschließlich über die Wiki-Team-Verbindungen des anfragenden Agenten (`TeamAccess::connectionsForUser`).

## Goals / Non-Goals

**Goals:**

- Browser- und geräteübergreifendes Caching erfolgreicher Wiki-Ask-Antworten direkt am Ticket (`wiki_ask_cache`), getrennt nach Team-Sichtbarkeit (`scope_hash`).
- Sofortige Cache-Auslieferung bei identischer erneuter Frage oder erneutem „Aus Ticket fragen“ (solange derselbe Kunden-Thread aktiv ist) ohne redundante KI- oder Provider-Aufrufe.
- Einheitliche, klickbare Verlaufsliste „Bisherige Antworten“ in Sidebar und Modal inklusive Löschen einzelner Einträge und explizitem „Neu generieren“.
- Saubere Löschung aller Cache-Zeilen über `WikiRetention` beim Entfernen eines Tickets.

**Non-Goals:**

- Keine Änderung am freien Suchfeld (`POST /wiki/ticket/search`) oder an der Maileingangssuche (`WikiSearchCache`).
- Keine automatische Hintergrund-Generierung von Wiki-Ask beim Maileingang (bleibt weiterhin strikt benutzerausgelöst gemäß `p1-5-wiki-ask`).
- Kein browserübergreifendes Teilen von Antworten zwischen Agenten mit unterschiedlichen Wiki-Team-Zugriffen.

## Decisions

1. **Tabellenschema `wiki_ask_cache` (`Entities/WikiAskCache`):**
   - Spalten: `id`, `conversation_id` (index), `scope_hash` (`char(64)` / `string(64)`), `request_hash` (`string(64)`), `from_ticket` (`boolean`), `thread_id` (`unsignedInteger`, `0` bei freien Fragen), `question` (`text`), `search_query` (`string(512)`), `answer` (`mediumText`), `answer_html` (`mediumText`), `sources_json` (`mediumText`), `timestamps()`.
   - Unique-Index auf `(conversation_id, scope_hash, request_hash)` für atomares Upsert je Anfrage innerhalb eines Team-Scopes.
   - Alternative verworfen: `localStorage` im Browser — überlebt keinen Geräte-/Browserwechsel und wäre nicht für Kollegen im selben Team-Scope am Ticket sichtbar.

2. **Team-Scope-Isolation (`scope_hash`):**
   - `scope_hash = hash('sha256', implode(',', sortedTeamIds))` aus den aktuellen `TeamAccess::connectionsForUser($user)`-Team-IDs (falls leer: `'none'`, wobei ohne Teams ohnehin kein Wiki-Zugriff besteht).
   - Warum `scope_hash` statt `user_id`? Agenten mit exakt derselben Team-Sichtbarkeit können Antworten am selben Ticket wiederverwenden, während Agenten mit anderen Team-Rechten niemals Antworten aus fremden Wissensbasen zu sehen bekommen.
   - Alternative verworfen: Caching nur nach `conversation_id` — würde bei gemischten Teams (z. B. IT vs. HR) unzulässig Inhalte aus eingeschränkten Sammlungen preisgeben.

3. **Normalisierter Anfrageschlüssel (`request_hash`):**
   - Freie Frage: Normalisierung mittels `trim` + Zusammenfassen von Whitespace (`preg_replace('/\s+/u', ' ', ...)`) + `mb_strtolower(..., 'UTF-8')`, gehasht als `sha256('q:' . $normalized)`.
   - Ticket-Frage (`from_ticket = true`): `sha256('ticket:' . (int) $threadId)` — dadurch bleibt dieselbe Ticket-Analyse bei unverändertem Kunden-Thread gecacht, während eine neue Kundenmail (`thread_id` ändert sich) automatisch eine frische Antwort erzeugt und der ältere Eintrag im Verlauf erhalten bleibt.

4. **Ablauf in `WikiTicketController::ask()` und `TicketPanel::payload()`:**
   - `WikiTicketController::ask()` prüft nach `conversationOrFail`, `hasAiEndpoint()` und Ermitteln von `scope_hash` sowie `request_hash`: Ist `!$force` gesetzt und existiert ein Eintrag in `WikiAskCache`, liefert der Controller sofort `{ status: 'success', cached: true, entry: ... }` (mit `answer`, `answer_html`, `sources`, `search_query`, `hits` falls vorhanden bzw. ohne erneute Provider-Suche).
   - Bei Cache-Miss oder `force = true`: normaler Zwei-Schritt-Ablauf (Suchbegriff-Rewrite → Team-Suche → Antwort-Generierung). Nur bei erfolgreicher Antwort (inkl. „keine passenden Wiki-Artikel gefunden“, nicht aber bei Endpunkt-/Netzwerkfehlern) speichert `WikiAskCache::store(...)` per `updateOrCreate` auf `(conversation_id, scope_hash, request_hash)` und berührt `updated_at` für die Sortierung „Neueste zuerst“.
   - `TicketPanel::payload()` und `POST /wiki/ticket/panel` liefern `ask_history` (absteigend nach `updated_at`, gedeckelt auf z. B. 25 Einträge pro Ticket & Scope) aus.
   - `POST /wiki/ticket/ask-history/delete` akzeptiert `conversation_id` + `id` (oder `key`/`request_hash`), prüft `conversationOrFail` und löscht nur Zeilen mit passendem `conversation_id` **und** `scope_hash`.

5. **Frontend-Synchronisation (`Public/js/module.js` + `sidebar.blade.php` + `module.css`):**
   - `sidebar.blade.php` übergibt `data-ask-history='@json($panel['ask_history'] ?? [])'` sowie `data-ask-history-delete-url` und zeigt unterhalb von `#wiki-ask-result` den Container `#wiki-ask-history`.
   - Das Modal (`.wiki-modal-pane-ask`) erhält denselben Verlaufs-Container (`.wiki-modal-ask-history`) innerhalb von `.wiki-modal-ask-result`.
   - `module.js` hält `askHistory` im Speicher synchron:
     - Beim Initialisieren (und nach `panel`-Refresh) wird die serverseitige `ask_history` geladen; existiert mindestens ein Eintrag, wird der neueste direkt als aktives `askState`-Ergebnis angezeigt (ohne das leere Fragefeld ungefragt zu füllen).
     - Vor dem `POST /wiki/ticket/ask` prüft `module.js` lokal `askHistory` auf denselben `request_key` (solange kein `force: true` aktiv ist) für sofortiges Umschalten ohne Netzwerk-Wartezeit; bei direktem Server-Aufruf schützt zusätzlich der serverseitige Cache.
     - Klick auf einen Verlaufseintrag übernimmt Antwort, Quellen, Suchbegriffe und bei freien Fragen den gespeicherten Fragetext ins Eingabefeld von Sidebar & Modal.
     - Klick auf das Entfernen-Symbol sendet `POST /wiki/ticket/ask-history/delete` und aktualisiert die Liste in Sidebar & Modal.

## Risks / Trade-offs

- [Änderung am System-Prompt oder Modell liefert geänderte Erwartung] → Ein Klick auf „Neu generieren“ (`force: true`) umgeht den Cache jederzeit gezielt und aktualisiert den Eintrag.
- [Geleertes oder nicht migriertes Schema bei Teil-Deployment] → Defensives `try/catch` analog `WikiShareSend` in `WikiRetention`, `TicketPanel` und `WikiTicketController` verhindert harte 500-Fehler, bis `php artisan module:migrate Wiki` gelaufen ist.
- [Anwachsen vieler Einträge pro Ticket] → `TicketPanel` liefert die letzten 25 Einträge absteigend nach `updated_at`; `WikiAskCache::store` kann optional je `(conversation_id, scope_hash)` ältere Überschüsse jenseits von 30 Einträgen bereinigen.

## Migration Plan

1. Datenbank-Migration `create_wiki_ask_cache` über `php artisan module:migrate Wiki` ausführen.
2. Bei Rollback: Migration zurückrollen (`wiki_ask_cache` droppen); bestehende Ticket-Suche, Verknüpfungen, Notizen und Wiki-Ask ohne Cache bleiben funktionsfähig.
