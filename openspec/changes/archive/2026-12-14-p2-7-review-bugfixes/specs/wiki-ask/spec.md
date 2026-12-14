# Spec Delta

## ADDED Requirements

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
