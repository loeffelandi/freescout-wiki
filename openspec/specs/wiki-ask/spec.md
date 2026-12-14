# wiki-ask Specification

## Purpose

„Wiki fragen“ antwortet aus den Volltext-Treffern, und nur wenn ein KI-Endpunkt eingetragen ist.

## Requirements

### Requirement: Ohne Endpunkt nur Suche
Das System MUST ohne KI-Endpunkt kein Fragefeld zeigen und die Mail nicht von einem Modell umformulieren. Suche, Lesen, Verknüpfen, Notiz, Entwurf und Share MUST davon unabhängig funktionieren.

#### Scenario: Kein Endpunkt
- **WHEN** kein KI-Endpunkt eingetragen ist und ein Agent ein Ticket öffnet
- **THEN** zeigt die Sidebar die Volltextsuche und kein Fragefeld

#### Scenario: Endpunkt entfernt
- **WHEN** der Endpunkt gelöscht wird
- **THEN** verschwindet das Fragefeld und die gespeicherten Verknüpfungen bleiben

### Requirement: Modell nur für die abgeschickte Frage
Ist ein Endpunkt eingetragen, MUST das Modell nur die vom Agenten abgeschickte Frage in Suchbegriffe und eine Antwort umsetzen. Die Suche beim Maileingang und die Hintergrundsuche beim Öffnen MUST ohne Modell laufen.

#### Scenario: Mail kommt an
- **WHEN** eine Kundenmail gespeichert wird und ein KI-Endpunkt eingetragen ist
- **THEN** sucht das System im Volltext und ruft das Modell dafür nicht auf

#### Scenario: Frage abgeschickt
- **WHEN** der Agent die Frage abschickt
- **THEN** formt das Modell daraus Suchbegriffe und antwortet aus den Treffern

### Requirement: Frage ist änderbar
Ist ein Endpunkt eingetragen, MUST das System eine aus der letzten Kundenmail vorausgefüllte Frage anbieten. Der Agent MUST sie vor dem Absenden ändern können. Die Suche MUST mit den Schlüsseln seiner Teams laufen.

#### Scenario: Vorausfüllung
- **WHEN** der Agent das Fragefeld öffnet
- **THEN** steht eine Frage aus der letzten Kundenmail darin und er kann sie ändern

#### Scenario: Geänderte Frage
- **WHEN** der Agent die Frage ändert und absendet
- **THEN** sucht das System mit der geänderten Frage und nicht mit der vorausgefüllten

### Requirement: Antwort nur aus Treffern
Die Antwort MUST nur aus den Volltext-Treffern entstehen und die Quelldokumente nennen. Findet die Suche nichts, MUST die Antwort das sagen und keine Inhalte außerhalb der Treffer behaupten. Ein Fehler des Endpunkts MUST die Trefferliste der normalen Suche stehen lassen.

#### Scenario: Mit Treffern
- **WHEN** der Agent die Frage abschickt und die Suche Treffer hat
- **THEN** erscheint eine Antwort mit diesen Quelldokumenten

#### Scenario: Keine Treffer
- **WHEN** die Suche nichts findet
- **THEN** sagt die Antwort, dass nichts gefunden wurde

#### Scenario: Endpunkt fällt aus
- **WHEN** der KI-Endpunkt nicht antwortet
- **THEN** nennt die Sidebar den Fehler und die Volltext-Treffer bleiben bedienbar

### Requirement: Antwort bleibt intern
Das System MUST die Antwort auf Wunsch in eine interne Notiz übernehmen. Es MUST die Antwort nicht in eine Kundenantwort schreiben. Es MUST aus Treffern keinen Text für eine Kundenantwort erzeugen.

#### Scenario: Notiz
- **WHEN** der Agent die Antwort als interne Notiz übernimmt
- **THEN** steht sie in der Notiz und nicht in einer Kundenantwort

#### Scenario: Quelle verknüpfen
- **WHEN** der Agent eine genannte Quelle verknüpft
- **THEN** gilt dafür die Verknüpfung aus `ticket-wiki-panel`

#### Scenario: Kein Text an den Kunden
- **WHEN** die Suche Treffer hat
- **THEN** entsteht daraus kein Text in einer Kundenantwort

### Requirement: Kein Versand des gespeicherten KI-Schlüssels an abweichende Endpunkte beim Modell-Laden
Beim Laden verfügbarer KI-Modelle MUST das System den gespeicherten KI-API-Schlüssel nur dann verwenden, wenn der angefragte Endpunkt mit dem aktuell gespeicherten KI-Endpunkt übereinstimmt. Weicht der Endpunkt ab und fehlt ein neuer Schlüssel, MUST das System die Anfrage ohne HTTP-Aufruf ablehnen.

#### Scenario: Admin wechselt KI-Preset und klickt ohne neuen Schlüssel auf „Modelle laden“
- **WHEN** ein KI-Endpunkt A mit Schlüssel gespeichert ist, der Admin im Formular Endpunkt B wählt, das Schlüsselfeld leer lässt und „Modelle laden“ klickt
- **THEN** lehnt das System die Anfrage ab und sendet keinen HTTP-Request mit dem gespeicherten Schlüssel von Endpunkt A an Endpunkt B

#### Scenario: Modelle laden für unveränderten gespeicherten Endpunkt
- **WHEN** der angefragte Endpunkt normalisiert dem gespeicherten KI-Endpunkt entspricht und das Schlüsselfeld leer bleibt
- **THEN** nutzt das System den gespeicherten KI-API-Schlüssel und gibt die geladenen Modelle zurück

### Requirement: Modell-Laden überschreibt keine gespeicherte Modellliste für ungespeicherte Endpunkte
Das Laden von Modellen für einen noch nicht gespeicherten, vom aktiven KI-Endpunkt abweichenden Endpunkt MUST NOT die gespeicherte Modellliste in den Optionen überschreiben.

#### Scenario: Modelle laden für neuen Endpunkt ohne anschließendes Speichern
- **WHEN** ein Admin für einen noch nicht gespeicherten Endpunkt B mit neuem Schlüssel Modelle lädt, das Einstellungsformular danach aber nicht speichert
- **THEN** bleibt die zuvor gespeicherte Modellliste für Endpunkt A in den Optionen unverändert

### Requirement: Kollisionsfreie Quellenzuordnung bei mehreren Instanzen desselben Providers
Die Quellenliste einer Wiki-Ask-Antwort MUST Treffer anhand von Provider-Konfiguration bzw. Basis-URL, Provider-Typ und Dokument-ID deduplizieren, konsistent zur Trefferliste und den nummerierten Textauszügen. Dokumente derselben numerischen ID auf zwei verschiedenen Instanzen MUST NOT einander verdrängen.

#### Scenario: Zwei Instanzen liefern dieselbe numerische Dokument-ID
- **WHEN** die Suche für „Wiki fragen“ Dokument `42` von Instanz A und Dokument `42` von Instanz B liefert und beide Auszüge nummeriert in den KI-Kontext eingehen
- **THEN** enthält die zurückgegebene Quellenliste beide Quellen in passender Reihenfolge zu den Fußnoten `[1]` und `[2]`

### Requirement: Kein KI-Aufruf ohne Wiki-Verbindungen
Verfügt ein Ticket im Zugriffsbereich des Agenten über keine einzige Wiki-Verbindung, MUST „Wiki fragen“ unmittelbar ohne Aufruf des KI-Endpunkts abbrechen und MUST NOT einen leeren Cache-Eintrag anlegen.

#### Scenario: Frage auf Ticket ohne Wiki-Verbindung
- **WHEN** ein Agent auf einem Ticket ohne zugeordnete Team- oder Postfach-Wiki-Verbindung eine Frage absendet
- **THEN** gibt das System ohne HTTP-Aufruf an den KI-Endpunkt eine entsprechende Meldung zurück und legt keinen Eintrag in `wiki_ask_cache` an
