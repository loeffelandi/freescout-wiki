# Spec Delta

## ADDED Requirements

### Requirement: Provider rendert den Dokumentkörper
Jeder Knowledge-Provider MUST den Rohtext eines gelesenen Dokuments in sicheres HTML umwandeln. Der Kern MUST dafür keinen eigenen Markdown-Pfad für einen bestimmten Anbieter verwenden.

#### Scenario: Lesen liefert HTML vom Provider
- **WHEN** der Agent einen Artikel über den Team-Provider liest
- **THEN** kommt der Anzeigetext als vom Provider gerendertes HTML und nicht als ungeparstes Markdown aus dem Core

#### Scenario: Unbekannter Provider-Stil bleibt isoliert
- **WHEN** ein späterer Provider andere Markierung nutzt
- **THEN** liefert nur dieser Provider sein HTML; der Outline-Renderer bleibt unberührt

### Requirement: Provider liefert eine Reader-Stilklasse
Jeder Knowledge-Provider MUST eine stabile CSS-Klassenkennung für den Reader liefern. Der Client MUST diese Klasse am Reader setzen.

#### Scenario: Outline-Klasse am Reader
- **WHEN** Outline den Artikel gerendert hat
- **THEN** trägt der Reader die Outline-Stilklasse und keine fremde Provider-Klasse

### Requirement: Outline-flavored Markdown
Der Outline-Provider MUST Outline-Markdown so rendern, dass Notices, Task-Listen, Tabellen, interne `/doc/`-Links, Mermaid-Diagramme und literale `\n` als sichtbare Struktur erscheinen und nicht als Rohsyntax stehen bleiben. Mentions im Outline-Format MUST als Pill kenntlich sein. Doc-Links MUST als Chip erscheinen. Das HTML MUST bereinigt sein; Provider-eigene Struktur-Klassen MUST danach erhalten bleiben.

#### Scenario: Notice-Block
- **WHEN** der Text `:::info` … `:::` enthält
- **THEN** erscheint ein Notice-Block und nicht die rohen `:::`-Zeilen

#### Scenario: Literaler Zeilenumbruch
- **WHEN** der Text die zwei Zeichen Backslash und `n` als Zeilenumbruch meint
- **THEN** erscheint ein Umbruch und nicht `\n` als Text

#### Scenario: Task-Liste
- **WHEN** der Text `- [ ]` oder `- [x]` enthält
- **THEN** erscheint eine erkennbare Checkbox-Liste

#### Scenario: Interner Dokumentlink
- **WHEN** der Text einen `/doc/{id}`-Link enthält
- **THEN** öffnet ein Klick denselben Wiki-Reader und keine Outline-Login-Seite

#### Scenario: Outline-Mention
- **WHEN** der Text `@[Name](mention://…)` enthält
- **THEN** erscheint eine Mention-Pill mit dem Namen und kein `mention://`-Link

#### Scenario: Mermaid-Fence
- **WHEN** der Text einen Codeblock `mermaid` oder `mermaidjs` enthält
- **THEN** erscheint ein Diagramm-Container und nicht die rohen Fence-Marker
