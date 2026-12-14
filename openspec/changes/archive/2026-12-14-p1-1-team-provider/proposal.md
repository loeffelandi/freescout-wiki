# Proposal

## Why

Agenten sollen das Wiki ihrer Gruppe am Ticket sehen, ohne einen eigenen Login in der Wissensbasis. Welche Wissensbasis das ist, soll austauschbar sein. Outline ist die erste, weil sie sich hier testen lässt.

## What Changes

- Ein FreeScout-Modul spricht Wissensbasen nur über eine Provider-Schnittstelle an.
- Am Team wählt ein Admin den Provider, die Gruppe und den Service-Account-Schlüssel.
- In diesem Change ist der Outline-Provider der einzige. Er spricht die öffentliche HTTPS-API.
- Ein Admin-Schlüssel listet nur Gruppen. Dokumente liest er nicht.
- Die Knowledge Base von FreeScout bleibt unverändert.

## Capabilities

### New Capabilities

- `knowledge-provider`: Die Ticket-Funktionen späterer Changes rufen nur diese Schnittstelle auf.
- `team-wiki-access`: Team, Provider, Gruppe und Service-Account. Suche folgt den Teams des Agenten.

### Modified Capabilities

Keine.

## Impact

- Neues Modul in diesem Repo. Setzt das Teams-Modul voraus.
- Spätere Changes `p1-2` bis `p1-5` bauen darauf. Phase 2 auch.
- Kein Entwurf, kein Share und kein „Wiki fragen“ in diesem Change.
