# 7. Agent ohne Outline-Login

Date: 2026-12-14

## Status

Accepted

Baut auf [2. Ein Service-Account pro Team](0002-ein-service-account-pro-team.md)

## Kontext

Agenten sollen Outline nicht selbst öffnen. Der Zugang zur Gruppe bleibt am Service-Account. Eine interne Dokument-URL wäre für sie eine Login-Seite.

## Entscheidung

Der Agent liest den Artikel in der Sidebar. Den Text holt das Modul mit dem Team-Schlüssel. Den Ablageort eines Entwurfs bestimmt der Admin am Team. Der Agent legt den Entwurf an und schreibt ihn nicht in Outline.

Verworfen:

- Die interne URL als Leseziel.
- Den Agenten bei jedem Entwurf Collection und Elternseite wählen zu lassen.

Was Lesen und Entwurf tun, steht in den OpenSpecs `ticket-wiki-panel` und `team-wiki-access`.

## Konsequenzen

- Veröffentlicht wird der Entwurf von jemandem mit Outline-Zugang.
- Ohne gespeicherten Ablageort gibt es keinen Entwurf.
