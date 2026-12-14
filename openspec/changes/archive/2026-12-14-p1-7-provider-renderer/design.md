# Design

## Context

Siehe proposal.md — Why. Heute rendert `WikiTicketController@read` über `Support/OutlineMarkdown` (Parsedown). Das Interface `KnowledgeProvider` kennt kein Rendering. Outline liefert weiterhin den Markdown-Export von `documents.info` (kein ProseMirror-JSON in diesem Change). FreeScout stellt Parsedown 1.7 und `Helper::purifyHtml` bereit. Die FreeScout-Purify-Allowlist erlaubt kaum Klassen und kein `aside`/`input`/`del`.

## Goals / Non-Goals

**Goals:**

- Rendering am Provider: `renderHtml` + `readerCssClass`.
- Outline-Renderer deckt Flavor-Lücken ab (Notices, `\n`, Tasks, Mentions, Doc-Chips, Mermaid, Tabellen, `/doc/`-Links).
- Modal zeigt Provider-HTML mit Provider-CSS-Klasse; Mermaid clientseitig aus Modul-Asset.

**Non-Goals:**

- Canonical JSON/`x-api-version: 3` / ProseMirror-Pipeline.
- Pixelgleiche Outline-UI; Annäherung reicht.
- Neue Composer-Abhängigkeit (kein Parsedown Extra als Paket) — Tabellen und Notices vor Parsedown als HTML vorbereiten.
- CDN-Scripts (CSP `script-src 'self'`).

## Decisions

### 1. Interface statt Core-Helper
- **Wahl:** `KnowledgeProvider::renderHtml($markdown)` und `readerCssClass()`.
- **Warum:** Passt zu „Kern kennt keinen Outline-Client“. Spätere Provider bringen eigenen Stil mit.
- **Alternative:** Core-Registry von Renderern nach Provider-ID — unnötig, wenn der Provider schon die Klasse ist.

### 2. OutlineRenderer im Outline-Paket
- **Wahl:** `Knowledge/Outline/OutlineRenderer.php`; `OutlineProvider` delegiert.
- **Warum:** Flavor-Logik bleibt neben OutlineClient/Provider.
- **Alternative:** League CommonMark mit Extensions — schwerer Deploy in FreeScout-Modul ohne Composer-Hook.

### 3. Extrahieren → Parsedown → Purify → Restore
Pipeline:

1. Literal `\n` → echte Newlines; `\\\n` → Soft-Break.
2. Mermaid-Fences ` ```mermaid ` / ` ```mermaidjs ` → Platzhalter + HTML-Block `.wiki-mermaid > pre.mermaid`.
3. Notices `:::type` … `:::` → `.wiki-notice` (Inhalt einzeln durch Parsedown; `<del>` → `<s>`).
4. Task-Zeilen `- [ ]` / `- [x]` → Liste mit ☐/☑ (kein `<input>`, Purify strippt Checkboxen).
5. Mentions `@[Name](mention://…)` → `.wiki-mention`-Pill.
6. `/doc/{id}` → `#wiki-doc/…` Deep-Links, dann `.wiki-doc-chip`.
7. Einfache Pipe-Tabellen → HTML-`<table>`.
8. Rest durch Parsedown (safeMode, breaks).
9. `Helper::purifyHtml` auf den Parsedown-Teil (Platzhalter bleiben Text).
10. Custom-Blöcke nach Purify wieder einsetzen (Klassen überleben so).

### 4. CSS unter `.wiki-provider-outline`
Reader-Body bekommt die Klasse aus der Read-Response. Styles in `Public/css/module.css` scoped.

### 5. Mermaid lokal
- Asset: `Public/js/mermaid.min.js`, URL über `data-mermaid-url` / Modul-Public-Pfad.
- Modal-JS lädt lazy und ruft `mermaid.run` auf den Nodes.

### 6. Entfernen von `Support/OutlineMarkdown`
Kein Thin-Wrapper; Aufrufer nur noch Provider. Tests zeigen auf `OutlineRenderer`.

## Risks / Trade-offs

- [Purifier strippt Klassen] → Mitigation: Custom-HTML erst nach Purify restoren.
- [Markdown bleibt lossy] → akzeptiert; JSON später eigener Change.
- [Mermaid-Bundle ~3.5 MB] → lazy load nur bei Diagramm im Artikel.
- [Mentions falsch positiv] → nur Outline-Syntax `@[…](mention://…)`, kein freies `@word`.

## Migration Plan

1. Interface + Fake + OutlineRenderer + CSS + mermaid.min.js deployen.
2. Controller/JS umstellen; `OutlineMarkdown` löschen.
3. Cache leeren; Modal-Reload.

Rollback: vorherigen Commit / Modulstand wiederherstellen.

## Open Questions

Keine für diesen Change.
