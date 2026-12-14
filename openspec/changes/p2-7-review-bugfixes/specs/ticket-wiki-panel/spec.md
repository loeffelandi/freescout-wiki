# Spec Delta

## ADDED Requirements

### Requirement: Origin-korrekte Auflösung bei Entwurfsabschluss und Mailbox-Quellenklicks
Wenn ein Agent über mehrere Team- oder Postfach-Verbindungen auf unterschiedliche Basis-URLs desselben Provider-Typs zugreift, MUST der nach einer Entwurfserstellung zurückgegebene Verknüpfungseintrag die Basis-URL der genutzten Verbindung enthalten, damit der „Öffnen in …“-Link auf der richtigen Instanz landet. Ein Klick auf eine Quellenangabe in „Wiki fragen“ MUST sowohl `team_id` als auch `mailbox_id` an den Reader übergeben.

#### Scenario: Entwurf wird auf zweiter Wiki-Instanz angelegt
- **WHEN** ein Agent einen Wiki-Entwurf über ein Team oder Postfach anlegt, das auf eine zweite Wiki-Instanz zeigt
- **THEN** liefert die Antwort die Basis-URL dieser Instanz mit und der anschließende Öffnen-Link verweist auf die richtige Origin

#### Scenario: Quellenklick in „Wiki fragen“ stammt aus Postfach-Verbindung
- **WHEN** ein Ticket eine Postfach-Verbindung auf Instanz A und eine Team-Verbindung desselben Providers auf Instanz B besitzt und der Agent in „Wiki fragen“ eine Quelle aus Instanz A anklickt
- **THEN** übermittelt der Client die `mailbox_id` der Quelle an den Lese-Endpunkt und öffnet das Dokument von Instanz A

### Requirement: Eingabe-Begrenzung und vollständige KI-Prüfung an Ticket-Endpunkten
Das System MUST optionale Sammlungsnamen beim Verknüpfen und Anlegen interner Notizen auf höchstens 255 Zeichen begrenzen, damit Datenbank-Schreibvorgänge nicht mit einem Serverfehler abbrechen. Bei „Wiki fragen“ MUST das System die Länge der abgeschickten Frage begrenzen und vor dem ersten KI-HTTP-Aufruf prüfen, dass Modell und entschlüsselter API-Schlüssel vorhanden sind.

#### Scenario: Überlanger Sammlungsname beim Verknüpfen oder in Notiz
- **WHEN** ein Request zum Verknüpfen oder Erstellen einer Notiz einen Sammlungsnamen mit mehr als 255 Zeichen übermittelt
- **THEN** kürzt das System den Wert sicher auf maximal 255 Zeichen und speichert den Eintrag ohne Serverfehler

#### Scenario: Unvollständige KI-Konfiguration bricht vor HTTP-Aufruf ab
- **WHEN** ein KI-Endpunkt gesetzt ist, aber das Modell fehlt oder der gespeicherte KI-Schlüssel nicht entschlüsselt werden kann, und ein Agent eine Frage absendet
- **THEN** liefert das System sofort einen Konfigurationsfehler zurück und sendet keinen Request mit leerem Bearer-Token

### Requirement: Entprellte Suche und Schutz vor überholten Antworten im Ticket-Frontend
Die Live-Suche in Sidebar und Wiki-Modal MUST schnelle Tippfolgen entprellen, statt für jeden einzelnen Tastendruck sofort eine neue Server-Anfrage auszulösen. Treffen Antworten aus parallelen Such-, Lese- oder Wiki-Ask-Anfragen zeitlich versetzt ein, MUST das Frontend veraltete Antworten verwerfen und ausschließlich die Antwort der zuletzt ausgelösten Anfrage anzeigen.

#### Scenario: Schnelle Eingabe im Suchfeld wird entprellt
- **WHEN** ein Agent innerhalb eines kurzen Tipp-Intervalls mehrere Zeichen hintereinander im Suchfeld eingibt
- **THEN** löst das Frontend erst nach Ende der Tipp-Pause eine Suchanfrage für den aktuellen Suchbegriff aus

#### Scenario: Ältere Such-, Lese- oder Ask-Antwort trifft verspätet ein
- **WHEN** Anfrage A vor Anfrage B gestartet wurde, die Antwort zu Anfrage A aber erst nach Anfrage B eintrifft
- **THEN** ignoriert das Frontend die verspätete Antwort A, beendet einen aktiven Ladezustand von B nicht vorzeitig und lässt das Ergebnis von Anfrage B unverändert stehen
