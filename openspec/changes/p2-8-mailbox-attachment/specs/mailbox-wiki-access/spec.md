# Spec Delta

## Purpose

Ein FreeScout-Postfach hängt an einem Provider-Eintrag mit eigenem Service-Account-Schlüssel. Die Verbindung gilt nur in Tickets dieses Postfachs.

## ADDED Requirements

### Requirement: Verbindung am Postfach
Das System MUST am Postfach einen Verweis auf einen angelegten Provider-Eintrag und den API-Schlüssel des Service-Accounts verschlüsselt speichern. Die Base-URL MUST aus dem gewählten Provider-Eintrag kommen. Der Service-Account MUST NOT ein FreeScout-Benutzer werden. Eingaben im API-Key-Feld, die wie eine URL aussehen, MUST beim Speichern abgelehnt werden.

#### Scenario: Speichern
- **WHEN** ein Admin am Postfach einen angelegten Provider-Eintrag und einen API-Schlüssel speichert
- **THEN** gelten Eintrag (Typ + Base-URL) und Schlüssel für Agenten in Tickets dieses Postfachs

#### Scenario: Unvollständige Verbindung
- **WHEN** ein Admin speichert, ohne Provider-Eintrag oder Schlüssel
- **THEN** lehnt das System das Speichern ab

#### Scenario: URL im API-Key-Feld abgelehnt
- **WHEN** ein Admin eine `https://`-URL statt eines API-Schlüssels in das API-Key-Feld einträgt und speichert
- **THEN** lehnt das System das Speichern mit einer verständlichen Fehlermeldung ab

#### Scenario: Unbekannter Eintrag abgelehnt
- **WHEN** ein Admin eine ID speichert, die keinem Provider-Eintrag entspricht
- **THEN** lehnt das System das Speichern ab

### Requirement: Höchstens ein Provider pro Postfach
Ein Postfach MUST an höchstens einem Provider-Eintrag hängen. Speichert der Admin dasselbe Postfach an einem anderen Eintrag, MUST das System die frühere Bindung ersetzen und darauf hinweisen.

#### Scenario: Umhängen
- **WHEN** ein Postfach bereits an Eintrag A hängt und der Admin es an Eintrag B speichert
- **THEN** hängt das Postfach nur noch an B und die UI weist auf das Umhängen hin

### Requirement: Löschen blockiert bei gebundenem Postfach
Das System MUST das Löschen eines Provider-Eintrags verweigern, solange mindestens ein Postfach diesen Eintrag gewählt hat.

#### Scenario: Löschen bei gebundenem Postfach
- **WHEN** mindestens ein Postfach diesen Eintrag gewählt hat und der Admin löscht
- **THEN** lehnt das System das Löschen ab und der Eintrag bleibt bestehen

### Requirement: Sichtbarkeit nur im Postfach-Ticket
Die Postfach-Verbindung MUST nur in Tickets dieses Postfachs gelten und MUST NOT auf Tickets anderer Postfächer ausgeweitet werden. Der Agent MUST das Postfach sehen dürfen.

#### Scenario: Ticket im gebundenen Postfach
- **WHEN** ein Agent ein Ticket in einem Postfach mit gespeicherter Verbindung öffnet und das Postfach sehen darf
- **THEN** kann er mit dem Schlüssel dieses Postfachs suchen und lesen

#### Scenario: Anderes Postfach
- **WHEN** derselbe Agent ein Ticket in einem anderen Postfach ohne eigene Verbindung öffnet
- **THEN** liefert dieses Postfach keine Wiki-Treffer aus seiner (fehlenden) Verbindung

### Requirement: Postfach und Team am selben Provider
Ein Provider-Eintrag MUST gleichzeitig Teams und Postfächer tragen dürfen. Jeder Anhang MUST den eigenen API-Schlüssel, Entwurfsort und die eigene Veröffentlichungsregel behalten.

#### Scenario: Beide Anhänge
- **WHEN** ein Admin am selben Provider-Eintrag ein Team und ein Postfach speichert
- **THEN** hängen beide am Eintrag und behalten jeweils ihren eigenen Schlüssel

### Requirement: Schlüssel bleibt serverseitig
Das System MUST den Postfach-API-Schlüssel nicht an den Browser ausliefern und MUST Schlüsselparameter vor Exception-Stack-Traces und Fehlerlogs schützen.

#### Scenario: Seitenaufruf
- **WHEN** ein Agent ein Ticket öffnet
- **THEN** enthält die Antwort an den Browser keinen API-Schlüssel des Postfachs
