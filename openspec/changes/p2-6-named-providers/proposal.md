# Proposal

## Why

Eine einzige Instanz-`wiki.base_url` erzwingt, dass alle Teams dieselbe Wissensbasis-Host-URL teilen. Mit mehreren Produkttypen (Outline, Docmost, BookStack, Confluence) und ggf. mehreren Instanzen braucht jede Anbindung ihre eigene Base-URL. Teams sollen weiter unterschiedliche Anbindungen und **eigene** API-Keys nutzen, aber nur aus zentral angelegten Provider-Einträgen wählen.

## What Changes

- **BREAKING:** Die globale Basis-URL `wiki.base_url` entfällt als alleinige Host-Quelle. Base-URL wandert in benannte Provider-Einträge.
- In den Wiki-Einstellungen kann ein Admin Provider anlegen/bearbeiten/löschen: Anzeigename, Typ (Registry-ID), HTTPS-Base-URL.
- Am Team wählt der Admin einen dieser Einträge und speichert weiterhin den Team-API-Key sowie die Draft-Ablage.
- Ausgehende Aufrufe und Same-Origin-Prüfungen nutzen die Base-URL des gewählten Provider-Eintrags.
- KI-Einstellungen (Endpunkt, Schlüssel, Modell) bleiben instanzweit und unverändert auf der Wiki-Settings-Seite.
- Migration: bestehende `wiki.base_url` + Team-`provider` werden in Provider-Einträge überführt; Team-Meta zeigt auf den passenden Eintrag.

## Capabilities

### New Capabilities

- `named-wiki-providers`: Verwaltung benannter Provider-Einträge (Name, Typ, Base-URL) in den Wiki-Einstellungen; Teams wählen nur aus diesen Einträgen.

### Modified Capabilities

- `team-wiki-access`: Team speichert Verweis auf Provider-Eintrag + eigenen Key; keine globale Base-URL mehr.
- `customer-article-share`: Same-Origin gegen die Base-URL des jeweiligen Provider-Eintrags, nicht gegen `wiki.base_url`.

## Impact

- Settings-UI, `InstanceSettings`, `TeamConnection`, Aufrufer von `InstanceSettings::baseUrl()`, Sidebar/`data-base-url`, Share-/Link-Same-Origin, Tech-Doku `docs/providers.md`, ggf. ADR.
- Bestehende Teams ohne Migration würden keine gültige Verbindung haben — Migrationsschritt ist Pflicht.
