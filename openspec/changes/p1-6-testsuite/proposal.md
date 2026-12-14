# Proposal

## Why

Die Modul-Logik braucht einen festen Lauf aller PHP-Tests, lokal und in CI, bevor ein Merge von außen eingeht.

## What Changes

- Ein Skript führt alle Tests unter `tests/` aus und bricht beim ersten Fehler ab.
- Eine GitHub-Action führt dasselbe Skript auf Pull Requests und auf `main` aus.
- Kein FreeScout-Container nötig für diese Suite; nur PHP-CLI.

## Capabilities

### New Capabilities

- `php-testsuite`: Ausführbare Suite ohne FreeScout-Laufzeit für Provider, Suche und Team-Logik.

### Modified Capabilities

Keine.

## Impact

- Entwickler und CI nutzen denselben Einstieg `tests/run.sh`.
