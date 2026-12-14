# Spec Delta

## ADDED Requirements

### Requirement: Best-effort-Entwurf ohne Draft-API
Wenn die Wiki-API des gewählten Providers keinen unveröffentlichten Entwurf unterstützt, MUST der Provider eine neue Seite best-effort anlegen. Das System MUST dieses Verhalten als Beta-Limit kenntlich machen. Titel und Ticket-Inhalt MUST wie beim normalen Entwurf gesetzt werden.

#### Scenario: Provider ohne Draft-Status
- **WHEN** der Agent bei einem Beta-Provider ohne Draft-API einen Entwurf anlegt
- **THEN** entsteht ein neuer Eintrag mit Betreff-Titel und Ticket-Inhalt, und das Limit ist als Beta erkennbar

#### Scenario: Confluence mit Draft
- **WHEN** das Team Confluence Cloud gewählt hat und die API einen Draft-Status anbietet
- **THEN** legt das System den Entwurf mit Draft-Status an
