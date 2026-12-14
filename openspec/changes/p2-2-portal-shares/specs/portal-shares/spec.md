# Spec Delta

## Purpose

Im Kundenportal eines Tickets stehen nur die öffentlichen Links, die bereits in einer Antwort gesendet wurden.

## ADDED Requirements

### Requirement: Nur gesendete Shares
Das System MUST im Kundenportal eines Tickets die Share-Links zeigen, die als gesendet gespeichert sind. Es MUST NOT interne Dokument-URLs, ungesendete Links und Entwürfe zeigen.

#### Scenario: Gesendeter Link
- **WHEN** ein Kunde ein Ticket öffnet, zu dem ein Share als gesendet gespeichert ist
- **THEN** sieht er diesen Share-Link

#### Scenario: Nur verknüpft
- **WHEN** ein Artikel am Ticket verknüpft, aber nicht als gesendet gespeichert ist
- **THEN** sieht der Kunde ihn im Portal nicht

#### Scenario: Entwurf
- **WHEN** zu dem Ticket ein unveröffentlichter Entwurf existiert
- **THEN** sieht der Kunde den Entwurf im Portal nicht

### Requirement: Portal legt nichts an
Das System MUST aus dem Kundenportal keinen Share anlegen, keine Frist ändern und keine Indexierung ändern.

#### Scenario: Kunde öffnet das Ticket
- **WHEN** der Kunde die Liste der Links öffnet
- **THEN** bleibt jeder Share in Ablauf, Freigabe und Indexierung unverändert

### Requirement: Fremdes Ticket
Das System MUST die Links nur dem Kunden zeigen, der das Ticket sehen darf.

#### Scenario: Anderer Kunde
- **WHEN** ein Kunde ein Ticket öffnet, das nicht seines ist
- **THEN** sieht er dessen Share-Links nicht
