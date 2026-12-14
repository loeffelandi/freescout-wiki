# Spec Delta

## ADDED Requirements

### Requirement: Ticket vereinigt Team- und Postfach-Schlüssel
Für ein Ticket MUST das System die Team-Verbindungen des Agenten und, wenn das Ticket-Postfach eine Verbindung hat und der Agent das Postfach sehen darf, genau diese eine Postfach-Verbindung bereitstellen. Ohne Team und ohne Postfach-Verbindung MUST die Sidebar melden, dass für dieses Ticket keine Wiki-Verbindung besteht.

#### Scenario: Nur Postfach
- **WHEN** der Agent in keinem Team mit Wiki-Schlüssel ist und das Ticket-Postfach eine Verbindung hat
- **THEN** stammen Treffer aus dem Schlüssel dieses Postfachs

#### Scenario: Team und Postfach
- **WHEN** der Agent Team-Schlüssel hat und das Ticket-Postfach ebenfalls einen Schlüssel hat
- **THEN** sucht das System mit beiden und unterdrückt keinen der Zugänge

#### Scenario: Weder Team noch Postfach
- **WHEN** weder Team- noch Postfach-Verbindung greift
- **THEN** zeigt die Sidebar, dass für dieses Ticket keine Wiki-Verbindung besteht

### Requirement: Dieselbe Seite einmal, Postfach-Schlüssel zuerst
Dieselbe Dokument-ID am selben Provider-Eintrag aus Team- und Postfach-Schlüssel MUST als ein Treffer erscheinen. Angezeigt MUST der Postfach-Treffer werden. Lesen und Wiki-Fragen MUST zuerst den Postfach-Schlüssel versuchen und danach die Team-Schlüssel. Schlägt ein Schlüssel fehl, MUST die Treffer des anderen stehen bleiben. Die Fehlermeldung MUST Teamname oder Postfachname nennen. Treffer unterschiedlicher Provider-Einträge MUST getrennt bleiben.

#### Scenario: Doppelte Seite am selben Eintrag
- **WHEN** Team- und Postfach-Schlüssel am selben Provider-Eintrag dieselbe Dokument-ID finden
- **THEN** erscheint die Seite einmal und der Treffer trägt die Postfach-Zuordnung

#### Scenario: Lesen bevorzugt Postfach
- **WHEN** der Agent diese Seite öffnet und der Postfach-Schlüssel den Text liefert
- **THEN** erscheint der Text aus dem Postfach-Schlüssel und kein zweiter Aufruf ist nötig

#### Scenario: Postfach-Schlüssel schlägt fehl
- **WHEN** der Postfach-Schlüssel den Text nicht liefert und ein Team-Schlüssel ihn liefert
- **THEN** erscheint der Text aus dem Team-Schlüssel und die Meldung nennt den ausgefallenen Postfachnamen

#### Scenario: Zwei Provider-Einträge
- **WHEN** Team und Postfach an unterschiedlichen Provider-Einträgen dieselbe numerische Dokument-ID finden
- **THEN** bleiben beide Treffer getrennt erhalten

### Requirement: Maileingang sucht auch die Postfach-Verbindung
Beim Speichern einer Kundenmail MUST das System zusätzlich zur Team-Suche einmal mit der Verbindung des Ticket-Postfachs suchen, falls vorhanden. Dieselbe Mail MUST dasselbe Postfach nicht ein zweites Mal suchen. Team- und Postfach-Ergebnisse MUST getrennt gespeichert werden, sodass IDs von Team und Postfach nicht kollidieren.

#### Scenario: Postfach mit Schlüssel
- **WHEN** eine Kundenmail in einem Postfach mit Wiki-Verbindung gespeichert wird
- **THEN** sind die Treffer dieses Postfachs gespeichert, bevor ein Agent das Ticket öffnet

#### Scenario: Dieselbe Mail noch einmal fürs Postfach
- **WHEN** dieselbe Kundenmail für dasselbe Postfach erneut verarbeitet wird
- **THEN** gibt es nur eine Postfach-Suche

### Requirement: Postfach-Zuordnung in Ticket-Aktionen
Ticket-Aktionen, die einen Anhang wählen (Lesen, Verknüpfen, Notiz, Wiki-Frage), MUST eine Postfach-Zuordnung nur akzeptieren, wenn sie dem Postfach des geladenen Tickets entspricht. Eine fremde Postfach-ID MUST abgelehnt werden.

#### Scenario: Fremde Postfach-ID
- **WHEN** ein Request eine Postfach-ID sendet, die nicht zum Ticket-Postfach gehört
- **THEN** lehnt das System die Aktion ab
