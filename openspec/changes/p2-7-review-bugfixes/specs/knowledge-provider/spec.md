# Spec Delta

## ADDED Requirements

### Requirement: Sichere HTML-Entwurfserstellung, CQL-Escaping und URL-Bildung für Confluence
Der Confluence-Provider MUST HTML-Entwürfe aus dem Ticket-Editor bereinigen und ohne Laufzeitfehler im Confluence-Storage-Format anlegen. Die CQL-Suche MUST doppelte Anführungszeichen sowie Backslashes absichern und leere Suchanfragen ohne fehlerhaften CQL-Ausdruck abfangen. Relative WebUI-Pfade MUST ohne fehlenden Schrägstrich und ohne doppeltes `/wiki/wiki`-Präfix zur Basis-URL zusammengesetzt werden.

#### Scenario: HTML-Entwurf aus dem Ticket-Editor anlegen
- **WHEN** ein Entwurf mit dem Inhaltsformat `html` über den Confluence-Provider angelegt wird
- **THEN** bereinigt der Provider das HTML und legt die Seite im Storage-Format erfolgreich ohne Laufzeitfehler an

#### Scenario: Suchbegriff mit Backslash oder leerer Anfrage
- **WHEN** eine Confluence-Suche mit einem Backslash am Ende des Begriffs oder mit leerem Begriff aufgerufen wird
- **THEN** erzeugt der Provider keinen syntaktisch ungültigen CQL-Ausdruck

#### Scenario: WebUI-Link enthält bereits das Wiki-Präfix
- **WHEN** die Confluence-Basis-URL auf `/wiki` endet und die API einen WebUI-Pfad mit führendem `/wiki/spaces/...` oder ohne führenden Schrägstrich liefert
- **THEN** entsteht eine gültige HTTPS-URL ohne doppeltes `/wiki/wiki` und ohne fehlenden Schrägstrich

### Requirement: Gültige BookStack-Seitenanlage in Kapiteln
Der BookStack-Provider MUST beim Anlegen einer Seite in einem Kapitel ausschließlich die gültige Kapitel-Zuordnung übermitteln und MUST NOT zusätzlich eine ungültige `book_id` von `0` mitsenden.

#### Scenario: Entwurf in einem BookStack-Kapitel
- **WHEN** ein Entwurf mit einer Kapitel-Ablagestelle (`chapter:<id>`) über den BookStack-Provider angelegt wird
- **THEN** enthält der API-Aufruf zum Anlegen der Seite die `chapter_id` und keine ungültige `book_id: 0`

### Requirement: Defensive Prüfung von Pflichtfeldern in Provider-Antworten
Jeder Knowledge-Provider MUST vor dem Zugriff auf Pflichtfelder wie die Dokument-ID in API-Antworten prüfen, ob diese vorhanden und nicht leer sind. Unerwartete oder unvollständige JSON-Antworten mit HTTP 200 MUST einen regulären Fehler zurückgeben und MUST NOT eine PHP-Warnung oder einen HTTP-500-Abbruch auslösen.

#### Scenario: Unvollständige Antwort beim Lesen eines Dokuments
- **WHEN** eine Wissensbasis beim Lesen oder Anlegen eines Dokuments mit HTTP 200 und einem JSON-Objekt ohne `id` antwortet
- **THEN** liefert der Provider ein strukturiertes Fehlerergebnis und wirft keine ungefangene PHP-Ausnahme
