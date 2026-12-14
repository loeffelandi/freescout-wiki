# Spec Delta

## ADDED Requirements

### Requirement: Gehärteter HTTPS-Transport
Der serverseitige HTTP-Transport MUST ausschließlich `https://`-Ziele zulassen, HTTP-Weiterleitungen nicht automatisch folgen sowie einen kurzen Connect-Timeout und einen begrenzten Gesamt-Timeout erzwingen.

#### Scenario: Nicht-HTTPS-URL im Transport abgelehnt
- **WHEN** der HTTP-Transport mit einer `http://`-URL aufgerufen wird
- **THEN** bricht er vor dem Verbindungsaufbau mit einem Fehler ab und überträgt keinen Authorization-Header

#### Scenario: Weiterleitung wird nicht gefolgt
- **WHEN** das Ziel mit HTTP 301 oder 302 auf einen anderen Host antwortet
- **THEN** folgt der Transport der Weiterleitung nicht und gibt keinen Bearer-Token an das Weiterleitungsziel weiter

#### Scenario: Begrenzte Antwortzeit bei Störung
- **WHEN** die Wissensbasis beim Verbindungsaufbau oder bei der Antwort hängt
- **THEN** bricht der Transport nach Connect- bzw. Gesamt-Timeout sauber ab und liefert eine Fehlerstruktur statt den Prozess lang zu blockieren

### Requirement: Sichere Block-Platzhalter und durchgehende HTML-Bereinigung
Der Outline-Renderer MUST pro Aufruf zufällige, nicht vorhersagbare Block-Platzhalter verwenden und auch den HTML-Inhalt innerhalb von Notices, Tabellen und Task-Listen vor dem Wiedereinsetzen bereinigen.

#### Scenario: Platzhalter-Text im Dokument bleibt neutral
- **WHEN** ein Markdown-Dokument den literalen Text eines Platzhalters (etwa `WIKIBLK0X`) in Text oder einer Link-URL enthält
- **THEN** wird dieser Text unverändert als Inhalt belassen und bricht kein HTML-Attribut auf

#### Scenario: Gefährliches Markup in Notice oder Tabelle
- **WHEN** eine Notice, Tabelle oder Task-Zeile unsicheres HTML oder unsichere Link-Schemas enthält
- **THEN** liefert der Renderer bereinigtes HTML ohne ausführbares Markup

### Requirement: Kontextsicheres Markdown-Rewriting
Der Outline-Renderer MUST literale `\n`-Sequenzen innerhalb von Code-Blöcken unverändert lassen und interne `/doc/`-Links nur bei relativen Pfaden oder URLs der konfigurierten Basis-URL auf den Wiki-Reader umschreiben.

#### Scenario: Backslash-n im Code-Block
- **WHEN** ein fenced Code-Block im Dokument `echo "a\nb";` enthält
- **THEN** bleibt `\n` im gerenderten Code-Block als Zeichenfolge erhalten und wird kein Zeilenumbruch

#### Scenario: Fremde URL mit /doc/-Pfad
- **WHEN** ein Dokument auf eine externe Domain mit `/doc/` im Pfad verlinkt, die nicht der konfigurierten Wiki-Basis-URL entspricht
- **THEN** bleibt der Link ein normaler externer Link und wird nicht auf `#wiki-doc/` umgeschrieben
