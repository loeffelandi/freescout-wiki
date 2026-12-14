# Tasks

## 1. Toolbar-Knopf

- [x] 1.1 Sidebar-`data-*` für Editor-Hover-Label ergänzen und Summernote-Knopf (Icon + Tip) nur bei vorhandener Wiki-Sidebar injizieren
- [x] 1.2 MutationObserver für lazy neu erzeugte Editoren wie bei Secrets verdrahten und manuell im Notiz-Editor prüfen
- [x] 1.3 Knopf nur bei interner Notiz (`is_note` / `isNote`) zeigen; in der Kundenantwort ausblenden und bei Moduswechsel synchronisieren

## 2. Einfüge-Modus

- [x] 2.1 Beim Knopf-Klick Range speichern, Einfüge-Modus setzen und Wiki-Modal öffnen
- [x] 2.2 Im Einfüge-Modus nur „Einfügen“ (Liste + Reader); Treffer-Klick öffnet Reader; Einfügen → Deep-Link-HTML, Modal schließen, nach `hidden` per `pasteHTML`; Abbruch ohne Änderung
- [x] 2.3 Ohne Einfüge-Modus weiterhin Reader öffnen; Deep-Link in der Notiz öffnet denselben Reader
- [x] 2.4 Einfügen und Modal-Einfüge-Modus ablehnen bzw. beenden, wenn keine Notiz aktiv ist
