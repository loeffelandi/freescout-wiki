# Design

## Context

Siehe proposal.md. Secrets injiziert per MutationObserver einen Knopf in `.note-toolbar`, speichert `summernote('saveRange')`, öffnet ein Modal und fügt nach `hidden.bs.modal` per `pasteHTML` ein. Wiki hat bereits Modal, Deep-Links und Sidebar-Dateninsel `#wiki-sidebar`. FreeScout nutzt einen Editor (`#body`) und unterscheidet Notiz/Antwort über `is_note` / `isNote()`.

## Goals / Non-Goals

**Goals:**

- Toolbar-Knopf wie Secrets (Icon + Hover), sichtbar nur bei interner Notiz.
- Bestehendes Wiki-Modal wiederverwenden; Einfüge-Modus nur Einfügen (Liste + Reader-Kopf).
- Einfügen: `#wiki-doc/{provider}/{teamId}/{id}` + Titel in den Notiz-Editor.

**Non-Goals:**

- Eigenes Editor-Modal oder zweites Such-UI.
- Wiki-Knopf oder Deep-Link-Einfügen in der Kundenantwort (kommt über `p1-4` / Share-URL).
- Automatisches Ticket-Verknüpfen beim Einfügen (bleibt optional über bestehende Aktionen).
- Wiki-Knopf auf Seiten ohne Ticket-Sidebar.

## Decisions

### 1. Injection wie Secrets
- **Wahl:** DOM-Injection in `.note-toolbar` + MutationObserver; nur wenn `#wiki-sidebar` existiert.
- **Warum:** Kein FreeScout-Core-Patch; gleiche Robustheit bei lazy Editor-Rebuilds.
- **Icon:** `glyphicon-book` (wie Wiki-Menü).

### 2. Nur Notiz-Modus
- **Wahl:** Sichtbarkeit über `isNote()` / `is_note`; Gruppe `.wiki-editor-btn-group` bei Antwort `hide`. Sync bei Klick auf Reply/Note und bei `change` von `is_note`.
- **Warum:** `#wiki-doc/…` funktioniert nur im Agent-UI; in Mails an Kunden nicht.
- **Guard:** `openEditorWikiInsert` / `queueEditorInsertFrom` starten nicht, wenn keine Notiz aktiv ist; Wechsel zur Antwort beendet den Einfüge-Modus.

### 3. Einfüge-Modus statt zweitem UI
- **Wahl:** Flag `editorInsert`; Knopf setzt Flag, speichert Textarea/Range, öffnet `ensureModal`.
- **UI:** Treffer nur mit Knopf „Einfügen“ (Icon + Text); Treffer-Klick öffnet den Reader; Reader-Kopf ebenfalls nur „Einfügen“.
- **Einfügen:** baut Deep-Link-HTML, setzt `pendingHtml`, schließt Modal; auf `hidden.bs.modal` → `restoreRange` + `pasteHTML`.
- **Ohne Einfüge-Modus:** Treffer öffnen weiter den Reader; normale Aktionen Verknüpfen/Notiz/Outline.

### 4. Kein CDN / kein neues Asset
- Logik in `Public/js/module.js`; Labels über `data-*` an der Sidebar.

### 5. Kundenantwort später über p1-4
- Derselbe Toolbar-Einstieg kann in `p1-4-customer-share` wieder sichtbar werden und statt Deep-Link die Share-Pipeline (vorhandener Share / Warnung + Anlegen) nutzen. Bis dahin bleibt der Knopf in der Antwort aus.

## Risks / Trade-offs

- [Mehrere Editoren] → aktiven Textarea vom geklickten Toolbar merken (wie Secrets).
- [Modal schon offen] → Einfüge-Modus setzen und Liste neu rendern; kein Doppel-Modal.
- [Leere Trefferliste] → Modal bleibt bedienbar (Suche); Einfügen erst mit Treffer/Reader.
- [Umschalten Notiz→Antwort bei offenem Modal] → Einfüge-Modus aus, normale Modal-Aktionen.

## Migration Plan

1. JS/Labels deployen; Hard-Reload Ticketseite.
2. Knopf nur im Notiz-Editor prüfen; in der Antwort ausgeblendet; Einfügen und Reader ohne Einfüge-Modus regressen.

Rollback: Injection entfernen / vorherigen `module.js`-Stand.
