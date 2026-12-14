# 8. Kunde bekommt einen Share

Date: 2026-12-14

## Status

Accepted

Baut auf [7. Agent ohne Outline-Login](0007-agent-ohne-outline-login.md)

## Kontext

Der Kunde hat keinen Outline-Zugang. Das ist beabsichtigt. Outline kann einen Link ohne Anmeldung erzeugen und ihn ablaufen lassen. Pro Dokument und API-Schlüssel gibt es nur einen Share.

## Entscheidung

In die Kundenantwort kommt nie die interne Dokument-URL. Ein schon veröffentlichter Share wird so gesendet, wie er ist. Fehlt er, darf der Agent einen Share für sieben Tage anlegen. Ein weiterer Klick vor Ablauf verlängert ihn nicht.

Verworfen:

- Die interne URL mitsenden.
- Einen neuen, unabhängigen Link pro Mail. Die API liefert denselben Share zurück.
- Jeden Klick das Ablaufdatum neu setzen. Der Link liefe dann nie aus, solange Agenten ihn weiterschicken.
- Eine Collection zu teilen.

Was der Button tut, steht in der OpenSpec `customer-article-share`.

## Konsequenzen

- Zwei Kunden können denselben Sieben-Tage-Link bekommen.
- Ein in Outline dauerhaft öffentliches Dokument bleibt dauerhaft öffentlich. Das Modul kürzt sein Ablaufdatum nicht.
