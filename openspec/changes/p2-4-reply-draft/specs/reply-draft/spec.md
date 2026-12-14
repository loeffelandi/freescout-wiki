# Spec Delta

## Purpose

Zum Ticket liegt ein Antwortvorschlag aus den Wiki-Treffern. Der Agent schickt ihn selbst ab.

## ADDED Requirements

### Requirement: Vorschlag nur aus Treffern
Ist ein KI-Endpunkt eingetragen und sind zur letzten Kundenmail Treffer gespeichert, MUST das System einen Antwortvorschlag nur aus diesen Treffern erzeugen. Ohne Endpunkt oder ohne Treffer MUST kein Vorschlag entstehen. Der Vorschlag MUST NOT eine interne Dokument-URL enthalten und MUST NOT einen Share anlegen. Findet die Suche nichts, MUST das System das im Vorschlag nicht durch erfundene Artikel ersetzen.

#### Scenario: Treffer liegen
- **WHEN** zur letzten Kundenmail Treffer gespeichert sind und ein Endpunkt eingetragen ist
- **THEN** steht ein Antwortvorschlag aus diesen Treffern in der Kundenantwort

#### Scenario: Kein Endpunkt
- **WHEN** kein KI-Endpunkt eingetragen ist
- **THEN** bleibt die Kundenantwort ohne diesen Vorschlag

#### Scenario: Nichts gefunden
- **WHEN** die Suche keine Treffer hat
- **THEN** entsteht kein Antwortvorschlag

### Requirement: Der Agent sendet
Das System MUST den Vorschlag nicht versenden. Der Agent MUST ihn ändern können. Verwirft er die Antwort, MUST nichts an den Kunden gehen.

#### Scenario: Noch nicht gesendet
- **WHEN** der Vorschlag in der Kundenantwort steht
- **THEN** ist keine Mail deswegen versendet

#### Scenario: Verworfen
- **WHEN** der Agent die Antwort verwirft
- **THEN** erhält der Kunde keine Mail

### Requirement: Änderung des Agenten bleibt
Eine Hintergrundsuche MUST einen vom Agenten geänderten Vorschlag stehen lassen. Hat er ihn nicht geändert und die Treffer sind andere, MUST der Vorschlag danach zu den neuen Treffern passen. Gleiche Treffer MUST den Vorschlag stehen lassen.

#### Scenario: Agent hat geschrieben
- **WHEN** der Agent den Vorschlag geändert hat und die Hintergrundsuche andere Treffer liefert
- **THEN** bleibt sein Text stehen

#### Scenario: Unberührt und neue Treffer
- **WHEN** der Agent den Vorschlag nicht geändert hat und die Hintergrundsuche andere Treffer liefert
- **THEN** ersetzt das System den Vorschlag anhand der neuen Treffer

#### Scenario: Dieselben Treffer
- **WHEN** die Hintergrundsuche dieselben Treffer liefert
- **THEN** bleibt der Vorschlag unverändert
