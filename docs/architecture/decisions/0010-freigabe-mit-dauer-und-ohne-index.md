# 10. Freigabe mit Dauer und ohne Index

Date: 2026-12-14

## Status

Accepted

Löst die feste Frist in [8. Kunde bekommt einen Share](0008-kunde-bekommt-einen-share.md) ab

Amended by [13. Vorhandene Shares bleiben](0013-vorhandene-shares-bleiben.md)

## Kontext

Ein Artikel, der noch nicht öffentlich ist, soll nicht durch einen Klick ins Internet gelangen. Die Dauer soll der Agent wählen. Suchmaschinen sollen den Link nicht aufnehmen. Stand ist das Share-Schema von Outline 1.13.0 vom 15. November 2026, derselbe Stand wie `main`. `shares.create` und `shares.update` nehmen `allowIndexing` und `expiresAt`. Die veröffentlichte OpenAPI-Datei hinkt dem hinterher. Eine Workspace-Vorgabe für die Frist gibt es nur in der lizenzierten Ausgabe. Die Frist am einzelnen Link setzt die Community-Ausgabe.

## Entscheidung

Ist kein veröffentlichter Share aktiv, warnt die Sidebar: der Artikel wird ohne Anmeldung im Internet lesbar, für die gewählte Zahl an Tagen, unter dem Link. Die Dauer ist 1 bis 7 Tage, vorausgefüllt mit 7. Abbrechen veröffentlicht nichts. Jeder neu angelegte Share hat die Indexierung aus. Ein Share, der indexiert werden darf, kommt nicht in die Kundenantwort.

Verworfen:

- Immer sieben Tage, ohne Nachfrage.
- Eine Dauer über sieben Tage.
- Einen indexierbaren Share so zu lassen. Vor dem Senden setzt das Modul `allowIndexing` auf falsch.

Was Warnung und Dauer tun, steht in der OpenSpec `customer-article-share`.

## Konsequenzen

- Ein schon öffentlicher Share ohne Indexierung geht weiter unverändert hinaus.
- Ein öffentlicher Share mit Indexierung wird vor dem Senden auf nicht indexierbar gestellt. Der Agent sieht das.
