# Tasks

## 1. Provider-Schnittstelle

- [x] 1.1 `KnowledgeProvider` um `renderHtml($markdown)` und `readerCssClass()` erweitern und prüfen, dass Fake/Outline ohne Fatal-Error instanziierbar sind
- [x] 1.2 `FakeProvider` mit escaped `nl2br` und Klasse `wiki-provider-fake` implementieren und Unit-Assertion auf Klasse + escaped HTML prüfen

## 2. Outline-Renderer

- [x] 2.1 `Knowledge/Outline/OutlineRenderer` mit Pipeline (Literal `\n`, Notices, Tasks, Mentions, Tabellen, `/doc/`-Links, Parsedown, Purify) anlegen und Tests für Notice, `\n`, Task, Doc-Link, Tabelle grün bekommen
- [x] 2.2 `OutlineProvider::renderHtml` / `readerCssClass` auf den Renderer legen und bestehenden Provider-Registry-Test grün halten
- [x] 2.3 `Support/OutlineMarkdown` entfernen und alle Aufrufer umbiegen; `tests/run.sh` grün

## 3. Ticket-Reader verdrahten

- [x] 3.1 `WikiTicketController@read` liefert `html` und `reader_class` vom Provider und keine Core-OutlineMarkdown-Nutzung mehr
- [x] 3.2 Modal-JS setzt `reader_class` am Reader-Body und ersetzt alte Provider-Klassen; manuell: Artikel mit Notice/`\n`/Checkbox zeigt Struktur
- [x] 3.3 CSS unter `.wiki-provider-outline` für Notices, Mentions, Tasks, Tabellen ergänzen und im Modal sichtbar prüfen

## Nachzüge (nach Apply)

- Mermaid-Fences, Outline-Mentions, Doc-Chips; Custom-Blöcke nach Purify restoren; Mermaid lokal (CSP).
- Specs/Design entsprechend nachgezogen.

## Workflow follow-up

- Nach Review: Change archivieren und Specs syncen, wenn das Projekt das verlangt.
