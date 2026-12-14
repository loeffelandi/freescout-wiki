# knowledge-provider Specification

## Purpose

FreeScout bindet eine Open-Source-Wissensbasis an, ohne dass Sidebar und spätere Funktionen den konkreten Anbieter kennen.

## Requirements

### Requirement: Nur über den Provider
Das System MUST eine Wissensbasis nur über den Provider ansprechen, der am Team gewählt ist. Der Kern MUST den Outline-Client nicht direkt aufrufen.

#### Scenario: Outline ist nur ein Provider
- **WHEN** eine spätere Funktion sucht oder liest
- **THEN** geht der Aufruf an den Provider des Teams und nicht an eine fest verdrahtete Outline-URL im Kern

#### Scenario: Provider kann keinen Kundenlink
- **WHEN** der gewählte Provider keinen Kundenlink anbietet
- **THEN** fehlt die Funktion zum Senden und die übrigen Provider-Funktionen bleiben nutzbar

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

### Requirement: Registrierte Beta-Provider
Das System MUST die Provider Docmost, BookStack und Confluence Cloud in der Registry anbieten. Jeder dieser Provider MUST als Beta gekennzeichnet sein. Outline MUST NOT als Beta gelten.

#### Scenario: Admin sieht Beta-Anbieter
- **WHEN** ein Admin den Provider am Team wählt
- **THEN** erscheinen Outline sowie Docmost, BookStack und Confluence Cloud, und die drei neuen sind als Beta erkenbar

#### Scenario: Outline ohne Beta
- **WHEN** Outline gewählt ist
- **THEN** trägt Outline keine Beta-Kennzeichnung

### Requirement: Beta-Provider erfüllen den Kernvertrag
Jeder Beta-Provider MUST Verbindungstest, Suche, Lesen, beschreibbaren Baum und Entwurf-Anlage über die Provider-Schnittstelle anbieten. Das System MUST diese Aufrufe nur über den am Team gewählten Provider ausführen.

#### Scenario: Suche über Docmost
- **WHEN** das Team Docmost gewählt hat und der Agent sucht
- **THEN** geht die Suche an den Docmost-Provider und nicht an Outline

#### Scenario: Lesen über BookStack
- **WHEN** das Team BookStack gewählt hat und der Agent ein Dokument öffnet
- **THEN** liefert der BookStack-Provider Titel, Körper und gerendertes HTML

### Requirement: Beta-Rendering isoliert und bereinigt
Jeder Beta-Provider MUST seinen Dokumentkörper in bereinigtes HTML umwandeln und eine eigene Reader-Stilklasse liefern. Das System MUST NOT Outline-Flavor-Rendering auf Beta-Provider anwenden.

#### Scenario: Eigene Reader-Klasse
- **WHEN** ein Beta-Provider einen Artikel rendert
- **THEN** trägt der Reader die Stilklasse dieses Providers und nicht `wiki-provider-outline`

### Requirement: Transport mit konfigurierbarem Auth und GET
Der serverseitige HTTP-Transport MUST neben JSON-POST mit Bearer-Auth auch JSON-GET und Aufrufe mit einem vom Caller gesetzten Authorization-Header unterstützen. HTTPS-Zwang, kein automatisches Folgen von Weiterleitungen und Timeouts MUST gelten.

#### Scenario: GET mit Token-Header
- **WHEN** ein Provider einen HTTPS-GET mit nicht-Bearer-Authorization ausführt
- **THEN** sendet der Transport genau diesen Header und folgt keiner Weiterleitung

#### Scenario: HTTP weiterhin abgelehnt
- **WHEN** der Transport mit einer `http://`-URL aufgerufen wird
- **THEN** bricht er vor dem Verbindungsaufbau ab und überträgt keinen Authorization-Header

### Requirement: Tech-Doku für Provider
Das Modul MUST eine Tech-Doku bereitstellen, die Vertrag, Credential-Formate, Beta-Status, bekannte Lücken und die Bitte um Tests durch Personen mit Instanz-Zugriff beschreibt.

#### Scenario: Doku erreichbar
- **WHEN** ein Beitragender die Provider-Tech-Doku öffnet
- **THEN** findet er Credential-Formate, Beta-Hinweis und Aufruf zu Tests oder PRs
