# Tasks

## 1. Persistenz und Referenzen

- [x] 1.1 `MailboxConnection` ergänzen (Mailbox laden, an `TeamConnection::get/save/clear` delegieren) und Unit-Test analog zu `team_connection_test.php` grün ausführen
- [x] 1.2 In `ProviderConfigs` `mailboxesForConfig`, `attachableMailboxes` und Referenzzählung für Löschen (Team oder Postfach) ergänzen; Test bestätigt Ablehnung bei gebundenem Postfach und Umhängen
- [x] 1.3 Migration: Spalte `mailbox_id` (default 0) und Unique `(conversation_id, team_id, mailbox_id, thread_id)` an `wiki_search_cache`; `WikiSearchCache` speichert/lädt Team- und Postfach-Zeilen getrennt; Entity-/Speicher-Test grün

## 2. Ticket-Laufzeit

- [x] 2.1 `connectionsForTicket` (Team + optionale Postfach-Verbindung) und Dedup über `provider_config_id` + Dokument-ID mit Postfach-Vorrang; Lesen/Share/Ask in derselben Reihenfolge; Tests für Dual-Zugang und getrennte Provider-Einträge grün
- [x] 2.2 `TicketPanel`, `InboundSearch`, `ShareSentMarker`, `DraftCreate`, `CustomerShareAction`, `WikiAsk` und `WikiTicketController` auf Ticket-Verbindungen umstellen; fremde `mailbox_id` abweisen; relevante Suite-Teile grün
- [x] 2.3 Sidebar und `module.js`: `mailbox_id` neben `team_id` mitschicken; Leerzustand „Keine Wiki-Verbindung für dieses Ticket.“; View-/JS-Assertions bzw. manuelle Smoke-Prüfung

## 3. Settings-UI und Teams-Gate

- [x] 3.1 Provider-Karte: Postfach-Liste, Modal (ohne `on*`), AJAX-Routen save/detach/attachable; ServiceProvider reicht Postfach-Zeilen und URLs; UI-Test erwartet Postfach-Liste und Modal-Felder
- [x] 3.2 Team-Liste/Modal nur bei `wiki.teams_available` (aktives Teams-Modul + `\Team`); ohne Modul keine leere Team-Zeile und keine Team-AJAX-Daten; Test mit Flag false bestätigt ausgeblendeten Block
- [x] 3.3 `module.json`: `requiredModules.teams` entfernen, Beschreibung um Postfächer ergänzen; Datei-Inhalt prüfen

## 4. Doku und Integration

- [x] 4.1 README: Postfächer und (nur mit Teams-Modul) Teams am Provider; Postfach-Schlüssel nur im Ticket-Postfach; Dedup/Postfach-Vorrang; ADR kurz (Team agentenweit, Postfach ticketspezifisch)
- [x] 4.2 `bash tests/run.sh` (bzw. im Container `docker exec -u nginx -w /data/Modules/Wiki freescout-app bash tests/run.sh`) grün

## Workflow follow-up

- Nach Review: Change archivieren und Specs syncen.
- Ausrollen in den Container ist ein eigener Schritt nach Apply.
