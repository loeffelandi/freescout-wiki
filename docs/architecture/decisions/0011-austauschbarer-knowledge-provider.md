# 11. Austauschbarer Knowledge-Provider

Date: 2026-12-14

## Status

Accepted

Löst die Festlegung auf einen späteren zweiten Provider in [6. Eigenes Modul, Outline zuerst](0006-eigenes-modul-outline-zuerst.md) ab

Amends [6. Eigenes Modul, Outline zuerst](0006-eigenes-modul-outline-zuerst.md)

Amended by [15. Beta-Provider ungetestet aus API-Doku](0015-beta-provider-ungetestet-aus-api-doku.md)

Amended by [16. Named Providers Base-URL pro Eintrag](0016-named-providers-base-url-pro-eintrag.md)

## Kontext

Das Modul soll verschiedene Open-Source-Wissensbasen anbinden. Outline ist die erste, weil sie hier läuft und sich testen lässt. Die Ticket-Oberfläche darf davon nicht abhängen.

## Entscheidung

Sidebar, Verknüpfung, Entwurf, Share und Wiki fragen reden nur mit einer Provider-Schnittstelle. Ein Provider kann Gruppen listen, suchen, lesen, einen beschreibbaren Baum liefern, einen unveröffentlichten Entwurf anlegen und, wenn er es kann, einen Kundenlink mit Frist und ohne Suchmaschinen-Index erzeugen. Kann er keinen Kundenlink, fehlt der Senden-Button. Am Team steht, welcher Provider gilt. In diesem Change gibt es nur den Outline-Provider.

Verworfen:

- Outline-Aufrufe in der Sidebar, mit einer zweiten Klasse irgendwann später.
- Diesen Change an Docmost oder eine andere Wissensbasis zu binden. Gebaut wird die Schnittstelle und der Outline-Provider.
- Pro Wissensbasis ein eigenes FreeScout-Modul.

## Konsequenzen

- Eine weitere Wissensbasis ist ein neuer Provider und eine Team-Auswahl, keine Änderung an der Sidebar.
- Was Outline konkret mit Frist, Index und einem Share pro Dokument tut, bleibt im Outline-Provider. Die OpenSpec `customer-article-share` beschreibt dieses Verhalten für den Outline-Provider.
- Die FreeScout-Knowledge-Base bleibt unangetastet. FreeScout selbst wird nicht gepatcht.
