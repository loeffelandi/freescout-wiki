# 15. Beta-Provider ungetestet aus API-Doku

Date: 2026-12-14

## Status

Accepted

Amends [11. Austauschbarer Knowledge-Provider](0011-austauschbarer-knowledge-provider.md)

## Kontext

Outline ist stabil angebunden. Docmost, BookStack und Confluence Cloud haben ausreichende öffentliche API-Dokus für einen rudimentären Provider, aber in diesem Projekt keine Testinstanzen. Warten auf Live-Validierung würde die Anbindung unnötig verzögern.

## Entscheidung

Docmost, BookStack und Confluence Cloud werden als **Beta-Provider** aus der API-Doku ausgeliefert, klar als ungetestet gekennzeichnet, mit Tech-Doku und Aufruf an Personen mit Instanz-Zugriff. Outline bleibt der stabile Default. Keine Live-E2E gegen fremde Wikis in CI.

## Konsequenzen

- Admins sehen Beta-Labels und Credential-Hinweise am Team.
- Customer-Share folgt dem, was die jeweilige API hergibt (Docmost ohne Frist; BookStack/Confluence ohne Share).
- Community-PRs und Issues verbessern die Beta-Provider; Stabilität erst nach Validierung.
