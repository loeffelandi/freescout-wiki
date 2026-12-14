# Spec Delta

## Purpose

Ein Kunde erhält einen Artikel nur als öffentlichen Link. Vorhandene Freigaben bleiben. Neue sind befristet und ohne Suchmaschinen-Index.

## ADDED Requirements

### Requirement: Keine interne URL
Das System MUST NOT die interne Dokument-URL in eine Kundenantwort setzen. Es MUST NOT eine ganze Sammlung teilen.

#### Scenario: Senden
- **WHEN** der Agent einen Artikel an den Kunden sendet
- **THEN** steht in der Antwort ein Share-Link und keine interne Dokument-URL

#### Scenario: Sammlung
- **WHEN** der Agent versucht, eine Sammlung zu teilen
- **THEN** entsteht kein Share für die Sammlung

### Requirement: Vorhandenen Share nicht ändern
Das System MUST einen aktiven veröffentlichten Share so in die Antwort setzen, wie er ist. Ablauf, Freigabe und Indexierung MUST bleiben. Ein abgelaufener Share MUST NOT als aktiv gelten.

#### Scenario: Schon öffentlich
- **WHEN** der Artikel einen aktiven veröffentlichten Share hat und der Agent sendet
- **THEN** verwendet die Antwort genau diese URL und Ablauf sowie Indexierung bleiben

#### Scenario: Indexierbar und schon öffentlich
- **WHEN** der aktive Share die Indexierung erlaubt
- **THEN** steht genau diese URL in der Antwort und die Indexierung bleibt an

#### Scenario: Abgelaufen
- **WHEN** der einzige Share abgelaufen ist
- **THEN** behandelt das System den Artikel als nicht öffentlich geteilt

### Requirement: Warnung und Dauer
Ohne aktiven veröffentlichten Share MUST das System vor dem Anlegen warnen, dass der Artikel danach ohne Anmeldung im Internet lesbar ist, für die gewählte Zahl an Tagen und unter dem Link. Der Agent MUST ganze Tage von 1 bis 7 wählen. Der Anfangswert MUST 7 sein. 0 und Werte über 7 MUST abgelehnt werden. Erst die Bestätigung MUST veröffentlichen. Abbrechen MUST nichts veröffentlichen.

#### Scenario: Noch nichts veröffentlicht
- **WHEN** der Agent einen Artikel ohne aktiven Share senden will
- **THEN** sieht er die Warnung, die Dauer steht auf 7, und es ist noch nichts veröffentlicht

#### Scenario: Drei Tage
- **WHEN** der Agent 3 Tage wählt und bestätigt
- **THEN** ist der Share ohne Anmeldung lesbar und läuft in drei Tagen ab

#### Scenario: Abbrechen
- **WHEN** der Agent die Warnung abbricht
- **THEN** bleibt der Artikel ohne veröffentlichten Share

#### Scenario: Acht Tage
- **WHEN** der Agent 8 Tage einträgt
- **THEN** lehnt das System den Wert ab und veröffentlicht nichts

#### Scenario: Null Tage
- **WHEN** der Agent 0 Tage einträgt
- **THEN** lehnt das System den Wert ab und veröffentlicht nichts

### Requirement: Neu ohne Index und ohne Unterseiten
Das System MUST einen neu angelegten Share ohne Suchmaschinen-Index und ohne Unterdokumente anlegen. Ein zweites Anlegen desselben Dokuments mit demselben Schlüssel MUST denselben Share fortschreiben und keinen zweiten Link erzeugen.

#### Scenario: Neu
- **WHEN** der Agent die Freigabe bestätigt
- **THEN** entsteht der Share ohne Index und ohne Unterdokumente

#### Scenario: Derselbe Schlüssel noch einmal nach Ablauf
- **WHEN** der Agent nach Ablauf erneut bestätigt
- **THEN** gilt derselbe Share für die neu gewählte Dauer und es gibt keine zweite URL

### Requirement: Teilen ohne Recht
Das System MUST das Anlegen ausblenden, wenn der Schlüssel nicht teilen darf. Einen schon sichtbaren aktiven Share MUST es weiter senden können.

#### Scenario: Kein Recht und nichts öffentlich
- **WHEN** der Schlüssel nicht teilen darf und kein aktiver Share existiert
- **THEN** gibt es keinen Button, der einen Share anlegt

#### Scenario: Kein Recht, aber schon öffentlich
- **WHEN** der Schlüssel nicht teilen darf und ein aktiver Share existiert
- **THEN** kann der Agent diesen Link senden und das System legt keinen neuen an

### Requirement: Am Ticket merken
Das System MUST am Ticket speichern, dass dieser Share in einer Antwort stand. Ein nicht gespeicherter Entwurf der Antwort MUST den Merker noch nicht setzen.

#### Scenario: Antwort gespeichert
- **WHEN** die Antwort mit dem Share-Link gespeichert ist
- **THEN** zeigt das Ticket, dass dieser Share gesendet wurde

#### Scenario: Antwort verworfen
- **WHEN** der Agent den Link in die Antwort setzt und die Antwort verwirft
- **THEN** zeigt das Ticket nicht, dass der Share gesendet wurde

### Requirement: Wiki-Knopf in der Kundenantwort
Das System MUST den Wiki-Knopf aus dem Antwort-Editor (derselbe Einstieg wie `p1-8` in der Notiz) in der Kundenantwort anbieten. Einfügen MUST dieselbe Share-Pipeline nutzen wie „An Kunden senden“ und MUST die öffentliche Share-URL in den Editor setzen. Das System MUST NOT `#wiki-doc/…` oder die interne Provider-URL über diesen Knopf in die Kundenantwort setzen. In der internen Notiz MUST der Deep-Link-Pfad aus `p1-8` unverändert bleiben.

#### Scenario: Einfügen in die Antwort
- **WHEN** der Agent in der Kundenantwort den Wiki-Knopf nutzt und einen Artikel einfügt
- **THEN** steht im Editor ein Share-Link und kein Deep-Link

#### Scenario: Notiz unverändert
- **WHEN** der Agent denselben Knopf in der internen Notiz nutzt
- **THEN** wird weiterhin der Deep-Link `#wiki-doc/…` eingefügt
