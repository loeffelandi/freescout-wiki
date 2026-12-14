# Design

## Context

Siehe [proposal.md](proposal.md). Die bestehenden Dateien unter `tests/` laufen schon mit `php tests/….php` im Container.

## Goals / Non-Goals

**Goals:**

- Ein Skript, eine CI-Job-Definition.

**Non-Goals:**

- PHPUnit, Browser-Tests, Tests gegen eine echte Outline-Instanz.

## Decisions

1. `tests/run.sh` findet `*_test.php` und ruft `php` auf.
2. GitHub Actions nutzt `php-cli` auf Ubuntu, ohne FreeScout.

## Risks / Trade-offs

- [Eloquent-abhängige Dateien] → bleiben aus der Suite oder stubben wie bisher `WikiSearchCache` über reine Support-Klassen.

## Migration Plan

- Sofort. Rollback: Skript und Workflow löschen.

## Open Questions

Keine.
