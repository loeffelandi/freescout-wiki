# Spec Delta

## Purpose

Mit eingerichtetem Endpunkt entstehen die Suchbegriffe der automatischen Suche einmal beim Maileingang.

## MODIFIED Requirements

### Requirement: Modell nur für die abgeschickte Frage
Ist ein Endpunkt eingetragen, MUST das Modell beim Speichern einer Kundenmail einmal kurze Suchbegriffe aus Betreff und dieser Mail bilden. Signatur und zitierte Historie MUST NOT an das Modell gehen. Die gespeicherte Suche und die Hintergrundsuche beim Öffnen MUST diese Begriffe benutzen und das Modell dabei nicht erneut aufrufen. Schlägt das Modell fehl, MUST die Suche mit Betreff und wenigen Wörtern der Mail weiterlaufen. Die vom Agenten abgeschickte Frage MUST das Modell weiterhin in Suchbegriffe und eine Antwort umsetzen.

#### Scenario: Mail kommt an
- **WHEN** eine Kundenmail gespeichert wird und ein KI-Endpunkt eingetragen ist
- **THEN** sucht das System mit den Suchbegriffen des Modells und speichert die Treffer vor dem Öffnen

#### Scenario: Öffnen
- **WHEN** der Agent das Ticket öffnet
- **THEN** wiederholt die Hintergrundsuche dieselben Suchbegriffe und ruft das Modell nicht erneut auf

#### Scenario: Modell fällt aus
- **WHEN** das Modell beim Maileingang nicht antwortet
- **THEN** sucht das System mit Betreff und wenigen Wörtern der Mail

#### Scenario: Frage abgeschickt
- **WHEN** der Agent die Frage abschickt
- **THEN** formt das Modell daraus Suchbegriffe und antwortet aus den Treffern
