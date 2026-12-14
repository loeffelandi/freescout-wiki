# Proposal

## Why

Der Artikeltext aus Outline kommt als Outline-flavored Markdown. Der aktuelle Core-Renderer (Parsedown) lässt Notices, Task-Listen, Tabellen und Literale `\n` roh stehen. Rendering gehört zum jeweiligen Provider, damit Outline (und spätere Anbieter) ihren Stil selbst liefern.

## What Changes

- Jeder Knowledge-Provider MUST den Dokumentkörper selbst nach HTML rendern und eine Reader-CSS-Klasse liefern.
- Der Outline-Provider MUST Outline-Markdown verstehen: Notices (`:::info|tip|warning|success`), Task-Listen, Outline-Mentions (`@[…](mention://…)`), Doc-Chips, Mermaid (`mermaid`/`mermaidjs`), Tabellen, `/doc/`-Deep-Links, Literal `\n`.
- FreeScout-Purify strippt Klassen und viele Tags — Custom-Blöcke MUST nach Purify wieder eingesetzt werden.
- Mermaid MUST aus dem Modul-Public-Pfad geladen werden (`script-src 'self'`), nicht von einem CDN.
- Der Ticket-Reader (Modal) MUST dieses HTML anzeigen und die Provider-CSS-Klasse setzen — kein generischer Core-Markdown-Pfad.
- Die zentrale `Support/OutlineMarkdown`-Hilfe wird entfernt.
- Baut auf `p1-1-team-provider` und dem bestehenden Ticket-Reader (Modal) auf. Kein ProseMirror/JSON als Canonical in diesem Change.

## Capabilities

### New Capabilities

Keine.

### Modified Capabilities

- `knowledge-provider`: Provider MUST Dokumentkörper rendern und eine Reader-Stilklasse liefern (ADDED, Main-Spec noch nicht archiviert).
- `ticket-wiki-panel`: Lesen als Provider-HTML im Modal und Outline-Button (ADDED, weil Main-Spec noch fehlt; ersetzt das frühere Sidebar-Rohtext-Lesen fachlich).

## Impact

- Interface `KnowledgeProvider`, `OutlineProvider`, `FakeProvider`.
- Neu: `Knowledge/Outline/OutlineRenderer` (+ Provider-CSS in `Public/css/module.css`, lokal `Public/js/mermaid.min.js`).
- `WikiTicketController@read` und Modal-JS.
- Tests für Outline-Flavor; Entfernen von `Support/OutlineMarkdown`.
