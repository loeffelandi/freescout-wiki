# 13. Vorhandene Shares bleiben

Date: 2026-12-14

## Status

Accepted

Löst den Umgang mit schon öffentlichen Shares in [10. Freigabe mit Dauer und ohne Index](0010-freigabe-mit-dauer-und-ohne-index.md) ab

Amends [10. Freigabe mit Dauer und ohne Index](0010-freigabe-mit-dauer-und-ohne-index.md)

## Kontext

Ein Dokument kann in Outline schon öffentlich geteilt sein, auch so, dass Suchmaschinen es indexieren dürfen. Das hat jemand dort entschieden. Das Modul soll diese Freigabe nicht nachträglich umschreiben.

## Entscheidung

Einen schon veröffentlichten Share sendet das Modul so, wie er ist. Ablauf, Freigabe und Indexierung bleiben. Einen Share, den das Modul neu anlegt, legt es ohne Suchmaschinen-Index an.

Verworfen:

- Die Indexierung eines vorhandenen Shares vor dem Senden auszuschalten.
- Einen indexierbaren vorhandenen Share nicht zu senden.

Was Senden und Neu-Anlegen tun, steht in der OpenSpec `customer-article-share`.

## Konsequenzen

- Ein bereits öffentlicher, indexierbarer Link geht unverändert an den Kunden.
- Nur die vom Modul erzeugte Freigabe ist garantiert ohne Index.
