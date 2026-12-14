# Spec Delta

## Purpose

Die Antwort auf „Wiki fragen“ bleibt intern. Der Antwortvorschlag ist ein eigener Text.

## MODIFIED Requirements

### Requirement: Antwort bleibt intern
Das System MUST die Antwort auf eine abgeschickte Frage auf Wunsch in eine interne Notiz übernehmen. Es MUST diese Antwort nicht in eine Kundenantwort schreiben. Der Antwortvorschlag aus `reply-draft` MUST davon getrennt bleiben.

#### Scenario: Notiz
- **WHEN** der Agent die Antwort als interne Notiz übernimmt
- **THEN** steht sie in der Notiz und nicht in einer Kundenantwort

#### Scenario: Quelle verknüpfen
- **WHEN** der Agent eine genannte Quelle verknüpft
- **THEN** gilt dafür die Verknüpfung aus `ticket-wiki-panel`

#### Scenario: Frage und Vorschlag
- **WHEN** ein Antwortvorschlag in der Kundenantwort steht und der Agent die Wiki-Antwort als Notiz übernimmt
- **THEN** bleibt der Vorschlag der Kundenantwort und die Wiki-Antwort steht nur in der Notiz
