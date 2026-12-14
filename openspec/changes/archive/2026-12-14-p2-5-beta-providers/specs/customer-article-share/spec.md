# Spec Delta

## ADDED Requirements

### Requirement: Share ohne Ablauffrist
Wenn der gewählte Provider öffentliche Shares anlegen kann, aber keine Ablauffrist über die API setzt, MUST das System vor dem Anlegen warnen, dass der Link ohne automatisches Ablaufdatum öffentlich bleibt, bis er in der Wissensbasis widerrufen wird. Das System MUST NOT eine Tageszahl als wirksame Frist für diesen Provider darstellen. Neu angelegte Shares MUST ohne Suchmaschinen-Index und ohne Unterseiten entstehen.

#### Scenario: Docmost ohne Frist
- **WHEN** das Team Docmost gewählt hat, kein aktiver Share existiert und der Agent senden will
- **THEN** sieht er die Warnung ohne wirksame Tagesfrist und es ist noch nichts veröffentlicht

#### Scenario: Docmost bestätigt
- **WHEN** der Agent die Warnung für Docmost bestätigt
- **THEN** entsteht ein öffentlicher Share ohne Index und ohne Unterseiten und ohne vom Modul gesetztes Ablaufdatum

#### Scenario: Docmost abbrechen
- **WHEN** der Agent die Warnung für Docmost abbricht
- **THEN** bleibt der Artikel ohne veröffentlichten Share

### Requirement: Kein Customer-Share ohne API
Wenn der gewählte Provider keinen Customer-Share anbietet, MUST das System das Anlegen und Einfügen eines Kundenlinks ausblenden. Suche, Lesen und Entwurf MUST nutzbar bleiben.

#### Scenario: BookStack ohne Share
- **WHEN** das Team BookStack gewählt hat und der Agent einen Artikel betrachtet
- **THEN** fehlt die Funktion zum Kundenshare und Lesen bleibt möglich

#### Scenario: Confluence ohne Share
- **WHEN** das Team Confluence Cloud gewählt hat
- **THEN** fehlt die Funktion zum Kundenshare
