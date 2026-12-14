# Proposal

## Why

Wiki-Verbindungen hängen heute nur an FreeScout-Teams. Postfächer ohne Team-Struktur brauchen denselben Anschluss an einen Provider-Eintrag, und Agenten, die über Team und Postfach denselben Provider erreichen, brauchen klare Regeln für Treffer, Lesen und Entwürfe. Das Teams-Modul darf keine harte Abhängigkeit mehr sein.

## What Changes

- An jedem Provider-Eintrag hängen Teams und Postfächer gleichzeitig. Jeder Anhang hat einen eigenen API-Schlüssel, Entwurfsort und eine eigene Veröffentlichungsregel.
- Ein Postfach hängt an höchstens einem Provider-Eintrag. Hängt es schon woanders, wird es umgehängt (Hinweis in der UI). Löschen eines Provider-Eintrags ist blockiert, solange ein Team oder ein Postfach ihn nutzt.
- Die Postfach-Verbindung ist nur in Tickets dieses Postfachs sichtbar. Team-Verbindungen bleiben agentenweit auf jedem Ticket des Agenten.
- Die Team-Liste, „Team hinzufügen“ und das Team-Modal erscheinen nur, wenn das FreeScout-Teams-Modul aktiv ist. Ohne Modul gibt es keine Team-Laufzeit und keine leere Team-Zeile.
- **BREAKING:** `requiredModules.teams` entfällt. Das Modul läuft ohne Teams; Team-Anhänge bleiben optional.
- Hängen Team und Postfach am selben Provider und öffnet ein Agent aus diesem Team ein Ticket in diesem Postfach, gelten beide Schlüssel. Dieselbe Seite (Provider-Eintrag plus Dokument-ID) erscheint einmal; gelesen, geteilt und für Wiki-Fragen wird zuerst der Postfach-Schlüssel genutzt. Ein fehlgeschlagener Schlüssel löscht die Treffer des anderen nicht.
- Entwürfe aus Team und Postfach bleiben beide wählbar. Angelegt wird nur das Ziel, das der Agent wählt.

## Capabilities

### New Capabilities

- `mailbox-wiki-access`: Postfach speichert denselben Anhang wie ein Team (Verweis auf Provider-Eintrag, verschlüsselter API-Schlüssel, Entwurfsort, Veröffentlichungsregel); Sichtbarkeit nur in Tickets dieses Postfachs; Umhängen und Lösch-Schutz analog zu Teams.

### Modified Capabilities

- `team-wiki-access`: Team-UI und Team-Laufzeit nur bei aktivem Teams-Modul; Teams bleiben agentenweit und dürfen denselben Provider-Eintrag wie Postfächer nutzen.
- `ticket-wiki-panel`: Ticket-Kontext vereinigt Team- und Postfach-Schlüssel; Deduplizierung und Postfach-Vorrang beim Lesen; Such-Cache unterscheidet `team_id` und `mailbox_id`.
- `draft-placement`: Entwürfe aus Team- und Postfach-Anhang bleiben beide wählbar; Anlegen nur am gewählten Ziel.
- `customer-article-share`: Kundenlink versucht den Postfach-Schlüssel zuerst, danach den Team-Schlüssel.

## Impact

- Settings-UI (`settings.blade.php`), AJAX-Routen, `ProviderConfigs`, `TeamAccess`/`TicketPanel`/`InboundSearch`/`ShareSentMarker`, `WikiSearchCache` (Migration `mailbox_id`), Sidebar/`module.js`, `module.json`, README, ADR.
- Bestehende Team-Anhänge bleiben gültig. Ohne Teams-Modul entfällt nur die Team-Oberfläche.
