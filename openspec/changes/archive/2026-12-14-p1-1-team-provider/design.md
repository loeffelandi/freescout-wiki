# Design

## Context

Siehe [proposal.md](proposal.md). Die Begründung steht in ADR 2 und ADR 11.

## Goals / Non-Goals

**Goals:**

- Provider-Schnittstelle und Outline-Provider. Team-Zeile mit Provider, Gruppe, Schlüssel.
- Auflösung der Schlüssel nach Team-Mitgliedschaft, serverseitig.

**Non-Goals:**

- Sidebar, Entwurf, Share, Wiki fragen, ein zweiter Provider.

## Decisions

1. Der Kern hängt von der Schnittstelle ab: Gruppen listen, suchen, lesen, beschreibbaren Baum, Entwurf, optional Kundenlink. Outline übersetzt das auf HTTPS mit Bearer-Token.
2. Basis-URL und Admin-Schlüssel sind Instanz-Einstellungen. Gruppe und Team-Schlüssel liegen an der Team-Zeile.
3. Die Vereinigung bei mehreren Teams passiert im Kern, nachdem jeder Provider-Aufruf mit dem jeweiligen Schlüssel lief.

## Risks / Trade-offs

- [Service-Account wird in weitere Gruppen gelegt] → das Team sieht mehr. Das Modul prüft die Mitgliedschaft nicht nach.
- [Outline nicht erreichbar] → das betroffene Team liefert einen Fehler, andere Teams bleiben.

## Migration Plan

- Modul aktivieren, pro Team einen Outline-Benutzer nur in der Gruppe anlegen, Schlüssel eintragen.
- Rollback: Modul deaktivieren. In der Wissensbasis ändert sich nichts.

## Open Questions

Keine.
