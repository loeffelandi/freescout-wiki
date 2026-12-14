# Spec Delta

## ADDED Requirements

### Requirement: Origin-korrekte Auflösung und Trennung bei mehreren Instanzen desselben Providers
Wenn ein Agent über mehrere Teams auf unterschiedliche Basis-URLs desselben Provider-Typs zugreift, MUST das System beim Lesen, Verknüpfen, Cachen beim Maileingang und beim Öffnen neu angelegter Entwürfe jeweils die Basis-URL der tatsächlich genutzten Team-Verbindung verwenden. Die Treffer-Deduplizierung MUST Treffer verschiedener Basis-URLs getrennt halten, damit identische numerische Dokument-IDs sich nicht verdrängen.

#### Scenario: Lesen fällt auf das zweite Team mit anderer Basis-URL zurück
- **WHEN** ein Agent einen verknüpften Artikel mit `team_id = 0` öffnet, Team A (`https://wiki-a.example`) den Zugriff verweigert und Team B (`https://wiki-b.example`) das Dokument liefert
- **THEN** erzeugt der Reader den „Öffnen in …“-Link mit der Origin `https://wiki-b.example` und nicht mit `https://wiki-a.example`

#### Scenario: Maileingangs-Cache behält die Basis-URL des Teams
- **WHEN** beim Maileingang Treffer für ein Team auf der zweiten Wiki-Instanz gecacht werden und ein Agent das Ticket öffnet
- **THEN** trägt der gecachte Treffer die Basis-URL dieses Teams und öffnet auf der richtigen Instanz

#### Scenario: Verknüpfen überträgt Team-Zuordnung der zweiten Instanz
- **WHEN** ein Agent einen Suchtreffer der zweiten Wiki-Instanz verknüpft
- **THEN** prüft und speichert das System die Dokument-URL gegen die Basis-URL des zugehörigen Teams, statt sie wegen Origin-Abweichung zu leeren

#### Scenario: Zwei Instanzen mit gleicher numerischer Dokument-ID
- **WHEN** ein Agent in zwei BookStack- oder Confluence-Teams auf unterschiedlichen Basis-URLs sucht und beide ein Dokument mit ID `42` zurückliefern
- **THEN** bleiben beide Treffer in der Ergebnisliste erhalten und keiner überschreibt den anderen

### Requirement: Eingabe-Begrenzung und vollständige KI-Prüfung an Ticket-Endpunkten
Das System MUST optionale Sammlungsnamen beim Verknüpfen und Anlegen interner Notizen auf höchstens 255 Zeichen begrenzen, damit Datenbank-Schreibvorgänge nicht mit einem Serverfehler abbrechen. Bei „Wiki fragen“ MUST das System die Länge der abgeschickten Frage begrenzen und vor dem ersten KI-HTTP-Aufruf prüfen, dass Modell und entschlüsselter API-Schlüssel vorhanden sind.

#### Scenario: Überlanger Sammlungsname beim Verknüpfen oder in Notiz
- **WHEN** ein Request zum Verknüpfen oder Erstellen einer Notiz einen Sammlungsnamen mit mehr als 255 Zeichen übermittelt
- **THEN** kürzt das System den Wert sicher auf maximal 255 Zeichen und speichert den Eintrag ohne Serverfehler

#### Scenario: Unvollständige KI-Konfiguration bricht vor HTTP-Aufruf ab
- **WHEN** ein KI-Endpunkt gesetzt ist, aber das Modell fehlt oder der gespeicherte KI-Schlüssel nicht entschlüsselt werden kann, und ein Agent eine Frage absendet
- **THEN** liefert das System sofort einen Konfigurationsfehler zurück und sendet keinen Request mit leerem Bearer-Token

### Requirement: Entprellte Suche und Schutz vor überholten Antworten im Ticket-Frontend
Die Live-Suche in Sidebar und Wiki-Modal MUST schnelle Tippfolgen entprellen, statt für jeden einzelnen Tastendruck sofort eine neue Server-Anfrage auszulösen. Treffen Antworten aus parallelen Such- oder Lese-Anfragen zeitlich versetzt ein, MUST das Frontend veraltete Antworten verwerfen und ausschließlich die Antwort der zuletzt ausgelösten Anfrage anzeigen.

#### Scenario: Schnelle Eingabe im Suchfeld wird entprellt
- **WHEN** ein Agent innerhalb eines kurzen Tipp-Intervalls mehrere Zeichen hintereinander im Suchfeld eingibt
- **THEN** löst das Frontend erst nach Ende der Tipp-Pause eine Suchanfrage für den aktuellen Suchbegriff aus

#### Scenario: Ältere Such- oder Lese-Antwort trifft verspätet ein
- **WHEN** Anfrage A vor Anfrage B gestartet wurde, die Antwort zu Anfrage A aber erst nach Anfrage B eintrifft
- **THEN** ignoriert das Frontend die verspätete Antwort A und lässt das Ergebnis von Anfrage B unverändert stehen

### Requirement: Provider-bewusster Cache-Schlüssel für Entwurfsfähigkeit
Der kurzzeitige Cache für die teambezogene Entwurfsfähigkeit MUST den effektiven Provider-Typ der Team-Verbindung im Cache-Schlüssel berücksichtigen, sodass ein Wechsel des Provider-Typs am benannten Eintrag sofort ohne veralteten Cache-Zustand wirksam wird.

#### Scenario: Provider-Typ am benannten Eintrag wird geändert
- **WHEN** ein Admin den Typ eines benannten Provider-Eintrags ändert und ein Agent unmittelbar danach ein Ticket öffnet
- **THEN** ermittelt das System die Entwurfsfähigkeit neu statt den Cache-Eintrag des vorherigen Provider-Typs auszuliefern
