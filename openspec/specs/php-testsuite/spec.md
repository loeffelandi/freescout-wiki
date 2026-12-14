# php-testsuite Specification

## Purpose

Die Suite prüft die serverseitige Wiki-Logik ohne FreeScout-Container.

## Requirements

### Requirement: Ein Einstieg
Das Repository MUST ein Skript bereitstellen, das alle PHP-Testdateien unter `tests/` ausführt. Schlägt ein Test fehl, MUST der Exit-Code ungleich null sein. Ohne Fehler MUST der Exit-Code null sein.

#### Scenario: Alle grün
- **WHEN** `tests/run.sh` läuft und alle Tests bestehen
- **THEN** ist der Exit-Code 0

#### Scenario: Ein Fehler
- **WHEN** ein Test fehlschlägt
- **THEN** ist der Exit-Code ungleich 0

### Requirement: CI auf Pull Requests
Das Repository MUST die Suite auf jedem Pull Request gegen `main` und auf Pushes nach `main` ausführen.

#### Scenario: PR
- **WHEN** ein Pull Request gegen `main` geöffnet oder aktualisiert wird
- **THEN** startet die Action die Suite
