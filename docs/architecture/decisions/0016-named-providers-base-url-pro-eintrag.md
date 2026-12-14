# 16. Named Providers Base-URL pro Eintrag

Date: 2026-12-14

## Status

Accepted

Amends [11. Austauschbarer Knowledge-Provider](0011-austauschbarer-knowledge-provider.md)

Amended by [17. Postfach neben Team](0017-postfach-neben-team.md)

## Kontext

Die Wiki-Instanz hatte eine globale `wiki.base_url`. Mehrere Wissensbasen (z. B. zwei Outline-Hosts oder Outline und Docmost) ließen sich so nicht sauber betreiben. API-Keys lagen bereits pro Team; die Host-URL nicht.

## Entscheidung

Provider-Einträge leben in den Wiki-Einstellungen (Anzeige-name, Registry-Typ, HTTPS-Base-URL). Teams wählen nur einen Eintrag und behalten den eigenen API-Schlüssel. Runtime und Same-Origin nutzen die Base-URL des gewählten Eintrags. Die globale `wiki.base_url` wird beim Upgrade migriert und ist keine Runtime-Quelle mehr.

## Konsequenzen

- Admins pflegen Hosts zentral; Teams tippen keine Base-URL mehr.
- Mehrere Origins pro Instanz sind erlaubt; Share-/Link-Checks laufen pro Verbindung.
- Löschen eines Eintrags ist blockiert, solange Teams ihn referenzieren.
