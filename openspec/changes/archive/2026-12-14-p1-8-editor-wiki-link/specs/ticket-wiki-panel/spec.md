# Spec Delta

## ADDED Requirements

### Requirement: Wiki-Knopf im Notiz-Editor
Das System MUST in der Summernote-Toolbar der internen Notiz einen Wiki-Knopf anbieten, sobald die Wiki-Sidebar am Ticket verfügbar ist. Der Knopf MUST ein Icon und einen sofortigen Hover-Hinweis haben. Im Modus Kundenantwort MUST der Knopf fehlen. Ohne Wiki-Zugang MUST der Knopf fehlen.

#### Scenario: Knopf in der Notiz sichtbar
- **WHEN** ein Agent ein Ticket mit Wiki-Sidebar öffnet und den Notiz-Editor nutzt
- **THEN** erscheint in der Editor-Toolbar ein Wiki-Knopf mit Hover-Text

#### Scenario: Knopf in der Antwort ausgeblendet
- **WHEN** der Agent in denselben Editor zur Kundenantwort wechselt
- **THEN** ist der Wiki-Knopf nicht sichtbar

#### Scenario: Kein Wiki-Zugang
- **WHEN** am Ticket keine Wiki-Sidebar verfügbar ist
- **THEN** erscheint kein Wiki-Knopf im Editor

### Requirement: Wiki-Link aus dem Notiz-Editor einfügen
Ein Klick auf den Wiki-Knopf MUST das bestehende Wiki-Modal im Einfüge-Modus öffnen. Im Einfüge-Modus MUST die Trefferliste statt Verknüpfen/Notiz/Outline nur „Einfügen“ zeigen, und der Reader-Kopf MUST ebenfalls nur „Einfügen“ zeigen. Ein Klick auf den Treffer MUST den Artikel im Reader öffnen. Wählt der Agent „Einfügen“, MUST das System den Wiki-Deep-Link (`#wiki-doc/…`) mit dem Dokumenttitel an der Cursor-Position in die Notiz einfügen und das Modal schließen. Der eingefügte Link MUST denselben Reader öffnen wie bestehende Notiz-Deep-Links. Die interne Provider-URL MUST NOT als `href` dienen. Das System MUST NOT denselben Deep-Link über diesen Knopf in eine Kundenantwort setzen.

#### Scenario: Einfügen aus der Liste
- **WHEN** der Agent den Wiki-Knopf in der Notiz nutzt und an einem Treffer „Einfügen“ wählt
- **THEN** steht in der Notiz ein klickbarer Deep-Link mit dem Titel und der Cursor bleibt sinnvoll nutzbar

#### Scenario: Einfügen aus dem Reader
- **WHEN** der Agent im Einfüge-Modus einen Treffer öffnet und im Reader-Kopf „Einfügen“ wählt
- **THEN** steht in der Notiz derselbe Deep-Link und das Modal schließt

#### Scenario: Artikel lesen ohne Einfügen
- **WHEN** der Agent im Einfüge-Modus einen Treffer anklickt
- **THEN** öffnet sich der Reader und der Editor-Inhalt bleibt unverändert, bis „Einfügen“ gewählt wird

#### Scenario: Abbrechen
- **WHEN** der Agent das Modal schließt, ohne einzufügen
- **THEN** bleibt der Editor-Inhalt unverändert
