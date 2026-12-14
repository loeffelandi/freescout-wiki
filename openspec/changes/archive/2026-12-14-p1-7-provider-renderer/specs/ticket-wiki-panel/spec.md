# Spec Delta

## ADDED Requirements

### Requirement: Lesen als Provider-HTML im Modal
Das System MUST den Artikeltext im Wiki-Modal als vom Team-Provider gerendertes HTML zeigen. Es MUST den Agenten dafür nicht auf die interne Dokument-URL schicken. Schlägt das Lesen fehl, MUST der übrige Treffer stehen bleiben. Roh-Markdown MUST NOT als Anzeigetext dienen, wenn der Provider HTML liefert. Mermaid im Artikel MUST clientseitig aus dem Modul-Asset gerendert werden.

#### Scenario: Treffer lesen
- **WHEN** der Agent einen Treffer zum Lesen wählt
- **THEN** erscheint gerendertes HTML im Modal und keine Login-Seite der Wissensbasis

#### Scenario: Lesen schlägt fehl
- **WHEN** das Lesen fehlschlägt
- **THEN** bleibt der Treffer sichtbar und der Reader nennt den Fehler

#### Scenario: Provider-Stil am Reader
- **WHEN** das HTML vom Provider kommt
- **THEN** trägt der Reader die Stilklasse dieses Providers

#### Scenario: Mermaid im Modal
- **WHEN** das HTML einen Mermaid-Container enthält
- **THEN** lädt der Client Mermaid vom Modul-Public-Pfad und zeichnet das Diagramm

### Requirement: In Outline öffnen
Das System MUST im Modal und an Treffern einen Outline-Öffnen-Control anbieten, der das Dokument in Outline in einem neuen Tab öffnet, sobald eine absolute Outline-URL bekannt ist.

#### Scenario: Outline-Button nach erfolgreichem Lesen
- **WHEN** das Lesen erfolgreich war und eine Outline-URL vorliegt
- **THEN** ist der Outline-Control bedienbar und öffnet diese URL in einem neuen Tab

#### Scenario: Keine Outline-URL
- **WHEN** das Lesen keine Outline-URL liefert
- **THEN** bleibt der Outline-Control im Reader verborgen

### Requirement: Reader- und Treffer-Aktionen
Das System MUST an Treffern und im Reader-Kopf Aktionen für Verknüpfen, interne Notiz und Outline anbieten. In der Trefferliste MUST Verknüpfen und Notiz beschriftet sein. Icon-only-Controls MUST einen sofortigen Hover-Hinweis haben.

#### Scenario: Aktionen am Treffer
- **WHEN** ein Treffer in Sidebar oder Modal-Liste erscheint
- **THEN** sind Verknüpfen und Notiz mit Icon und Kurzlabel bedienbar

#### Scenario: Aktionen im Reader
- **WHEN** ein Artikel erfolgreich geladen wurde
- **THEN** sind Verknüpfen, Notiz und Outline im Reader-Kopf bedienbar
