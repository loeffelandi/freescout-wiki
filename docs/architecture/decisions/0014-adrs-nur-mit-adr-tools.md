# 14. ADRs nur mit adr-tools

Date: 2026-12-14

## Status

Accepted

Amends [1. Record architecture decisions](0001-record-architecture-decisions.md)

## Kontext

Neue ADRs und Status-Verknüpfungen entstanden bisher als freie Markdown-Dateien. Nummern, Ablösungen und Links liefen dabei auseinander. Mit `adr-tools` gibt es einen festen Weg dafür.

## Entscheidung

Neue ADRs, Ablösungen und Status-Links entstehen nur mit `/usr/bin/adr`. Die Ablage bleibt `docs/architecture/decisions/`. Die deutsche Vorlage liegt unter `templates/template.md`. Der Inhalt von Kontext, Entscheidung und Konsequenzen wird nach `adr new` ausgefüllt. Verhalten bleibt in OpenSpec.

Verworfen:

- ADR-Dateien von Hand anzulegen oder umzubenennen.
- Status-Links und Ablösungen von Hand zu schreiben.

## Konsequenzen

- `adr new`, `adr new -s` und `adr link` sind der einzige Weg für Struktur und Status.
- Vorhandene ADR-Texte bleiben stehen. Eine geänderte Entscheidung bleibt eine neue ADR.
