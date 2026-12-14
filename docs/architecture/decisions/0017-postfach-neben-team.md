# 17. Postfach neben Team

Date: 2026-12-14

## Status

Accepted

Amends [16. Named Providers Base-URL pro Eintrag](0016-named-providers-base-url-pro-eintrag.md)

## Kontext

Wiki-Anhänge lagen nur am Team. Postfächer ohne Team-Struktur brauchen denselben Anschluss an einen Provider-Eintrag. Ein Agent kann über Team und Postfach denselben Provider erreichen.

## Entscheidung

An jedem Provider-Eintrag hängen Teams und Postfächer, jedes mit eigenem API-Schlüssel, Entwurfsort und eigener Veröffentlichungsregel. Die Team-Verbindung bleibt agentenweit. Die Postfach-Verbindung gilt nur in Tickets dieses Postfachs. Dieselbe Seite (Provider-Eintrag plus Dokument-ID) erscheint einmal; gelesen wird zuerst mit dem Postfach-Schlüssel. Die Team-Oberfläche gibt es nur bei aktivem Teams-Modul.

## Konsequenzen

- `requiredModules.teams` entfällt.
- Such-Cache trennt Team- und Postfach-Zeilen über `mailbox_id`.
- Löschen eines Providers ist blockiert, solange ein Team oder ein Postfach ihn nutzt.
