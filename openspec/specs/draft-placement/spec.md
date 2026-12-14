# draft-placement Specification

## Purpose

Ein Entwurf aus dem Ticket landet entweder fest an einer Stelle oder dort, wo der Agent innerhalb der Schreibrechte wählt.

## Requirements

### Requirement: Modus am Team
Das System MUST am Team den Modus fest oder frei speichern. Fest MUST eine Stelle verlangen. Frei MUST ohne Stelle speicherbar sein. Ein anderer Wert MUST abgelehnt werden.

#### Scenario: Fest mit Stelle
- **WHEN** ein Admin fest wählt und eine Stelle speichert
- **THEN** gilt diese Stelle für Entwürfe dieses Teams

#### Scenario: Frei
- **WHEN** ein Admin frei speichert
- **THEN** ist keine Stelle gespeichert

#### Scenario: Fest ohne Stelle
- **WHEN** ein Admin fest speichert und keine Stelle nennt
- **THEN** lehnt das System das Speichern ab

### Requirement: Schreibrecht
Im festen Modus MUST „Entwurf anlegen“ ausbleiben, wenn die Stelle fehlt oder der Schlüssel sie nicht bearbeiten darf. Im freien Modus MUST es ausbleiben, wenn der Schlüssel nichts bearbeiten darf. Die Sidebar MUST den Grund nennen.

#### Scenario: Feste Stelle ohne Recht
- **WHEN** der Modus fest ist und der Schlüssel die Stelle nicht bearbeiten darf
- **THEN** ist Anlegen nicht ausführbar und die Sidebar nennt das fehlende Recht

#### Scenario: Frei ohne beschreibbare Stelle
- **WHEN** der Modus frei ist und der Schlüssel nichts bearbeiten darf
- **THEN** ist Anlegen nicht ausführbar und die Sidebar nennt das fehlende Recht

### Requirement: Fest ohne Baum
Im festen Modus MUST das System den Entwurf an der gespeicherten Stelle anlegen und keinen Baum zeigen.

#### Scenario: Ein Klick
- **WHEN** der Modus fest ist und der Agent das Anlegen bestätigt
- **THEN** entsteht der Entwurf an der gespeicherten Stelle und es erscheint kein Baum

### Requirement: Frei nur beschreibbare Stellen
Im freien Modus MUST das System nur Collections und Dokumente zeigen, die der Schlüssel dieses Teams bearbeiten darf. Lesbare Stellen ohne Schreibrecht MUST NOT erscheinen. Der Agent MUST eine Stelle wählen, bevor der Entwurf entsteht.

#### Scenario: Zwei Collections
- **WHEN** der Modus frei ist und der Schlüssel zwei Collections bearbeiten darf, eine davon nur lesen
- **THEN** zeigt der Baum die beschreibbare Collection und nicht die nur lesbare

#### Scenario: Ohne Wahl
- **WHEN** der Agent im freien Modus keine Stelle wählt
- **THEN** entsteht kein Entwurf

### Requirement: Mehrere Teams
Gehört der Agent zu mehreren Teams, die Entwürfe erlauben, MUST er zuerst das Team wählen. Danach MUST der Modus dieses Teams gelten.

#### Scenario: Fest und frei
- **WHEN** ein Team fest und ein anderes frei eingestellt ist und der Agent das freie Team wählt
- **THEN** gilt der Baum dieses Teams und nicht die feste Stelle des anderen

### Requirement: Entwurf bleibt unveröffentlicht
Das System MUST den Entwurf unveröffentlicht anlegen. Der Titel MUST der Betreff sein, gekürzt auf 100 Zeichen. Der Text MUST den Link zum Ticket, die Kundenadresse und die letzte Kundenmail enthalten. Danach MUST das Ticket den Entwurf zeigen. Der Agent MUST ihn nicht in der Wissensbasis bearbeiten.

#### Scenario: Langer Betreff
- **WHEN** der Betreff länger als 100 Zeichen ist und der Agent anlegt
- **THEN** hat der Entwurf einen Titel von höchstens 100 Zeichen und ist unveröffentlicht

#### Scenario: Am Ticket sichtbar
- **WHEN** der Entwurf angelegt ist
- **THEN** zeigt das Ticket ihn und der Agent erhält keine Bearbeitung in der Wissensbasis

### Requirement: Best-effort-Entwurf ohne Draft-API
Wenn die Wiki-API des gewählten Providers keinen unveröffentlichten Entwurf unterstützt, MUST der Provider eine neue Seite best-effort anlegen. Das System MUST dieses Verhalten als Beta-Limit kenntlich machen. Titel und Ticket-Inhalt MUST wie beim normalen Entwurf gesetzt werden.

#### Scenario: Provider ohne Draft-Status
- **WHEN** der Agent bei einem Beta-Provider ohne Draft-API einen Entwurf anlegt
- **THEN** entsteht ein neuer Eintrag mit Betreff-Titel und Ticket-Inhalt, und das Limit ist als Beta erkenbar

#### Scenario: Confluence mit Draft
- **WHEN** das Team Confluence Cloud gewählt hat und die API einen Draft-Status anbietet
- **THEN** legt das System den Entwurf mit Draft-Status an
