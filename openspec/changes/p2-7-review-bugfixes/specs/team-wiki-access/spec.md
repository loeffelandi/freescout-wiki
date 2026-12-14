# Spec Delta

## ADDED Requirements

### Requirement: Kein Schlüssel-Reuse über Provider-Wechsel hinweg
Das System MUST einen gespeicherten Team-API-Schlüssel beim Speichern oder beim Verbindungstest nur dann wiederverwenden, wenn der ausgewählte Provider-Eintrag unverändert bleibt. Wechselt ein Admin auf einen anderen Provider-Eintrag und lässt das Schlüsselfeld leer oder maskiert, MUST das System den Vorgang ablehnen und MUST NOT den bisherigen Schlüssel an das neue Ziel senden oder speichern.

#### Scenario: Verbindungstest mit neuem Provider-Eintrag ohne neuen Schlüssel
- **WHEN** ein Team an Provider-Eintrag A gebunden ist und der Admin im Formular auf Provider-Eintrag B wechselt und ohne Eingabe eines neuen Schlüssels „Verbindung testen“ klickt
- **THEN** bricht das System den Test mit einer Fehlermeldung ab und sendet keinen HTTP-Request mit dem Schlüssel von Eintrag A an den Host von Eintrag B

#### Scenario: Speichern mit neuem Provider-Eintrag ohne neuen Schlüssel
- **WHEN** ein Admin ein bestehendes Team auf einen anderen Provider-Eintrag umstellt und das API-Key-Feld leer lässt
- **THEN** lehnt das System das Speichern ab und behält die bisherige Verbindung unverändert bei

#### Scenario: Unveränderter Provider-Eintrag behält Schlüssel
- **WHEN** ein Admin den Provider-Eintrag unverändert lässt, das API-Key-Feld leer lässt und den Entwurfsmodus ändert
- **THEN** übernimmt das System den bestehenden Schlüssel und speichert die Änderung

### Requirement: Einmalige Legacy-Migration ohne Pro-Request-Team-Scan
Das System MUST die Migration einer früheren globalen Basis-URL in benannte Provider-Einträge höchstens einmalig ausführen, sobald die Migration erfolgreich abgeschlossen ist. Nachfolgende Seitenaufrufe, API-Requests und Hintergrund-Jobs MUST NOT erneut alle Teams aus der Datenbank laden, um nach Migrationsbedarf zu suchen.

#### Scenario: Zweiter Request nach abgeschlossener Migration
- **WHEN** die Legacy-Migration bereits abgeschlossen wurde und ein weiterer HTTP-Request eintrifft
- **THEN** erkennt das System den abgeschlossenen Zustand ohne vollständige Team-Abfrage und ohne erneute Provider-Erzeugung

### Requirement: Konsistente Validierung beim Speichern der Wiki-Einstellungen
Das System MUST alle Änderungen an benannten Provider-Einträgen in den Wiki-Einstellungen vor dem Schreiben prüfen, sodass ungültige Zeilen keine halbfertigen Teiländerungen hinterlassen. Ein Fehler beim Speichern der Provider-Einträge MUST NOT still von einer nachfolgenden KI-Einstellungsprüfung verdeckt oder überschrieben werden.

#### Scenario: Fehlender Anzeigename beim Bearbeiten eines Eintrags
- **WHEN** ein Admin bei einem bestehenden Provider-Eintrag den Anzeigenamen leert und speichert
- **THEN** meldet das System einen verständlichen Fehler für den fehlenden Anzeigenamen und übernimmt keine inkonsistenten Teiländerungen

#### Scenario: Provider-Fehler bleibt neben KI-Einstellungen sichtbar
- **WHEN** beim Speichern der Wiki-Einstellungen ein Provider-Eintrag eine ungültige Basis-URL hat und gleichzeitig KI-Einstellungen fehlerhaft sind
- **THEN** geht die Fehlermeldung des Provider-Eintrags nicht stillschweigend verloren

## MODIFIED Requirements

### Requirement: Schlüssel bleibt serverseitig
Das System MUST den API-Schlüssel nicht an den Browser ausliefern und MUST sowohl skalare Schlüsselparameter als auch strukturierte Verbindungs-Parameter, die entschlüsselte Schlüssel enthalten, vor dem Erscheinen in Exception-Stack-Traces und Fehlerlogs schützen.

#### Scenario: Seitenaufruf
- **WHEN** ein Agent ein Ticket öffnet
- **THEN** enthält die Antwort an den Browser keinen API-Schlüssel

#### Scenario: Ausnahme bei Provider-Aufruf
- **WHEN** während eines Provider-Aufrufs eine unerwartete Ausnahme geloggt wird
- **THEN** enthält der geloggte Stack-Trace weder den vollständigen API-Schlüssel noch dessen Prefix

#### Scenario: Ausnahme in einem Hilfsaufruf mit Verbindungs-Array
- **WHEN** während einer Entwurfs- oder Share-Prüfung, der ein Verbindungs-Array mit entschlüsseltem Schlüssel übergeben wurde, eine unerwartete Ausnahme geworfen wird
- **THEN** enthält der Stack-Trace den entschlüsselten Schlüssel nicht
