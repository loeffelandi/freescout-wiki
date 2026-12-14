# Tasks

## 1. Persistenz und Migration

- [x] 1.1 `ProviderConfig`-Store (lesen/schreiben/validieren: id, label, type, https base_url) gegen Registry-Typen implementieren und Unit-Tests für HTTPS-Zwang sowie unbekannten Typ grün ausführen
- [x] 1.2 Migration: aus `wiki.base_url` + Team-`provider` Einträge erzeugen, Team-Meta auf `provider_config_id` umbiegen; Test mit Fake-Option/Meta prüft Umbiegen
- [x] 1.3 Löschen blockieren solange Teams referenzieren; Test bestätigt Ablehnung bei gebundener Referenz

## 2. Team-Verbindung und Runtime

- [x] 2.1 `TeamConnection` auf `provider_config_id` + Key umstellen; `type`/`base_url` aus Config auflösen; bestehende Aufrufer von `InstanceSettings::baseUrl()` auf Connection-Base-URL umbiegen; Suite-Teile für Team/Share grün
- [x] 2.2 Same-Origin für Shares/Links gegen Config-Base-URL der jeweiligen Verbindung; Test mit zwei Origins grün
- [x] 2.3 Team-Edit-UI: Dropdown nur angelegte Einträge (Anzeigename), Hinweis wenn keine existieren; View-/Logik-Test

## 3. Wiki-Settings-UI

- [x] 3.1 Settings-View: globale Basis-URL-Feld entfernen; CRUD-Liste für Provider-Einträge; KI-Block unverändert speicherbar; manuell bzw. Settings-Test speichern/laden
- [x] 3.2 `WikiServiceProvider`-Hooks für `wiki.base_url` entfernen bzw. auf Config-Store umstellen; Connection-Test nutzt Config-URL des Teams

## 4. Doku und Abschluss

- [x] 4.1 `docs/providers.md` und README: Base-URL pro Eintrag, Team wählt Eintrag + Key; ADR kurz „Named Providers“ mit adr-tools
- [x] 4.2 `bash tests/run.sh` grün

## Workflow follow-up

- Nach Review: Change archivieren und Specs syncen; mit `p2-5-beta-providers` Reihenfolge beachten (instanzweite Base-URL-Anforderung entfällt).
