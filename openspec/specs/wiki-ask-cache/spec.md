# wiki-ask-cache Specification

## Purpose

Speichert erfolgreiche Wiki-Ask-Antworten serverseitig am Ticket je Team-Sichtbarkeit, liefert wiederholte identische Anfragen ohne erneuten KI-Aufruf aus dem Cache und macht bisherige Antworten im Tab „Fragen“ von Sidebar und Modal direkt abrufbar.

## Requirements

### Requirement: Serverseitiger Cache erfolgreicher Wiki-Ask-Antworten
Das System MUST erfolgreiche Wiki-Ask-Antworten serverseitig pro Konversation und Team-Scope (`scope_hash`) mit normalisiertem Anfrageschlüssel, Fragetext oder Ticket-Bezug, Antworttext, gerendertem HTML, Quellenliste und Suchbegriffen speichern. Fehlgeschlagene Anfragen und Fehlerantworten MUST NOT gespeichert werden.

#### Scenario: Erfolgreiche freie Frage wird gecacht
- **WHEN** ein Agent eine freie Frage an das Wiki abschickt und der KI-Endpunkt erfolgreich antwortet
- **THEN** speichert das System die Antwort samt Quellen und Suchbegriffen am Ticket unter dem normalisierten Frageschlüssel und dem Team-Scope des Agenten

#### Scenario: Ticket-Frage wird je Kunden-Thread gecacht
- **WHEN** ein Agent „Aus Ticket fragen“ auslöst und der KI-Endpunkt erfolgreich antwortet
- **THEN** speichert das System die Antwort am Ticket mit Bezug auf die aktuelle Kunden-Thread-ID

#### Scenario: Fehler wird nicht gecacht
- **WHEN** der KI-Endpunkt oder die Wiki-Suche bei einer Frage fehlschlägt
- **THEN** legt das System keinen Cache-Eintrag an und überschreibt keinen vorhandenen gültigen Eintrag

### Requirement: Cache-Treffer ohne erneuten KI-Aufruf
Wird eine identische freie Frage (unabhängig von Groß-/Kleinschreibung und mehrfachen Leerzeichen) oder „Aus Ticket fragen“ bei unveränderter Kunden-Thread-ID erneut gestellt, MUST das System die vorhandene Cache-Antwort für denselben Team-Scope zurückliefern, ohne Such- oder Antwort-Modell erneut aufzurufen.

#### Scenario: Identische Frage trifft Cache
- **WHEN** eine bereits gecachte Frage mit abweichender Großschreibung oder zusätzlichen Leerzeichen im selben Team-Scope erneut abgeschickt wird
- **THEN** liefert das System die gespeicherte Antwort sofort zurück und führt keinen KI-Aufruf aus

#### Scenario: Aus Ticket fragen bei unverändertem Kunden-Thread
- **WHEN** ein Agent nach einer bereits gecachten Ticket-Frage ohne neue Kundenmail erneut auf „Aus Ticket fragen“ klickt
- **THEN** zeigt das System die gecachte Antwort ohne erneuten KI-Aufruf an

#### Scenario: Neue Kundenmail invalidiert Ticket-Schlüssel
- **WHEN** nach einer gecachten Ticket-Frage eine neue Kundenmail im Ticket eintrifft und der Agent auf „Aus Ticket fragen“ klickt
- **THEN** erkennt das System den neuen Kunden-Thread, generiert eine aktuelle Antwort und behält den älteren Verlaufseintrag abrufbar

### Requirement: Explizites Neugenerieren aktualisiert den Cache
Das System MUST im Tab „Fragen“ von Sidebar und Modal eine Aktion zum expliziten Neugenerieren anbieten, die trotz vorhandenem Cache eine frische Antwort erzeugt und den zugehörigen Cache-Eintrag aktualisiert.

#### Scenario: Antwort neu generieren
- **WHEN** der Agent bei einer gecachten Antwort „Neu generieren“ auslöst
- **THEN** ruft das System Suche und KI-Endpunkt erneut auf, ersetzt den Cache-Eintrag dieses Schlüssels mit dem neuen Ergebnis und zeigt es sofort an

### Requirement: Team-Scope-Isolation und Ticket-Berechtigung
Das System MUST Cache- und Verlaufseinträge nur für Agenten abrufbar und löschbar machen, die Zugriff auf die Konversation haben und deren Team-Scope (`scope_hash`) mit dem Eintrag übereinstimmt.

#### Scenario: Unterschiedliche Team-Verbindungen sehen keinen fremden Cache
- **WHEN** Agent A (Team IT) eine Wiki-Ask-Antwort am Ticket erzeugt und Agent B (Team HR ohne IT-Zugriff) dasselbe Ticket öffnet
- **THEN** sieht Agent B den Cache-Eintrag von Agent A nicht und erhält bei gleicher Frage eine eigene Antwort aus den HR-Dokumenten

#### Scenario: Gleicher Team-Scope teilt den Verlauf
- **WHEN** Agent A und Agent C dieselben Wiki-Team-Verbindungen besitzen und nacheinander dasselbe Ticket öffnen
- **THEN** stehen Agent C die zuvor von Agent A gecachten Antworten unmittelbar im Verlauf zur Verfügung

#### Scenario: Fremdes Ticket wird abgewiesen
- **WHEN** ein Benutzer ohne Mailbox-Zugriff auf die Konversation den Verlauf abrufen oder einen Eintrag löschen möchte
- **THEN** verweigert das System den Zugriff

### Requirement: Verlaufsliste „Bisherige Antworten“ in Sidebar und Modal
Das System MUST alle am Ticket im aktuellen Team-Scope vorhandenen Cache-Einträge beim Öffnen des Tickets laden und im Tab „Fragen“ sowohl in der Sidebar als auch im Modal als klickbare Liste „Bisherige Antworten“ in absteigender zeitlicher Reihenfolge darstellen. Ein Klick auf einen Eintrag MUST die zugehörige Antwort samt Quellen ohne Server-Neugenerierung anzeigen und bei freien Fragen den Fragetext ins Eingabefeld übernehmen.

#### Scenario: Verlauf nach Seiten-Reload wieder abrufbar
- **WHEN** ein Agent mehrere Fragen am Ticket gestellt hat, die Seite neu lädt und den Tab „Fragen“ öffnet
- **THEN** zeigt das System die Liste „Bisherige Antworten“ mit allen gespeicherten Einträgen und deren Zeitstempeln an

#### Scenario: Frühere Antwort per Klick wiederherstellen
- **WHEN** der Agent einen früheren Eintrag in „Bisherige Antworten“ anklickt
- **THEN** zeigen Sidebar und Modal sofort die gespeicherte Antwort, die Suchbegriffe, die Quellen und bei freien Fragen den gespeicherten Fragetext an

### Requirement: Verlaufseintrag einzeln entfernen
Das System MUST pro Eintrag in „Bisherige Antworten“ eine Löschaktion anbieten, die genau diesen Cache-Eintrag serverseitig im aktuellen Team-Scope entfernt.

#### Scenario: Eintrag aus Verlauf löschen
- **WHEN** der Agent das Entfernen-Symbol eines Verlaufseintrags anklickt
- **THEN** löscht das System nur diesen Eintrag am Server und entfernt ihn aus der Verlaufsliste in Sidebar und Modal
