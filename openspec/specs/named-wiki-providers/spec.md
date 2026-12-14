# named-wiki-providers Specification

## Purpose

Admins legen in den Wiki-Einstellungen benannte Wissensbasis-Anbindungen an (Typ und Base-URL). Teams wählen nur aus diesen Einträgen und behalten jeweils einen eigenen API-Schlüssel.

## Requirements

### Requirement: Provider-Einträge in den Wiki-Einstellungen
Das System MUST Adminen erlauben, Provider-Einträge anzulegen, zu bearbeiten und zu löschen. Jeder Eintrag MUST einen Anzeigenamen, einen registrierten Provider-Typ und eine HTTPS-Base-URL haben. Die KI-Einstellungen MUST auf derselben Settings-Seite bleiben und MUST NOT Teil eines Provider-Eintrags werden.

#### Scenario: Eintrag anlegen
- **WHEN** ein Admin Name, Typ Outline und eine `https://`-Base-URL speichert
- **THEN** erscheint der Eintrag in der Liste und ist für Teams auswählbar

#### Scenario: HTTP-Base-URL abgelehnt
- **WHEN** ein Admin eine Base-URL mit `http://` speichern will
- **THEN** lehnt das System das Speichern ab

#### Scenario: Unbekannter Typ abgelehnt
- **WHEN** ein Admin einen Typ speichert, der nicht in der Provider-Registry steht
- **THEN** lehnt das System das Speichern ab

#### Scenario: KI bleibt instanzweit
- **WHEN** ein Admin KI-Endpunkt und Modell speichert
- **THEN** gelten diese Werte instanzweit und nicht pro Provider-Eintrag

### Requirement: Mindestens Anzeigename und Typ eindeutig nutzbar
Das System MUST jeden Provider-Eintrag mit einer stabilen internen ID speichern. Der Anzeigename MUST in der Team-Auswahl sichtbar sein. Zwei Einträge MAY denselben Typ und unterschiedliche Base-URLs haben.

#### Scenario: Zwei Outline-Instanzen
- **WHEN** ein Admin zwei Einträge vom Typ Outline mit unterschiedlichen Base-URLs anlegt
- **THEN** kann ein Team den einen und ein anderes Team den anderen wählen

### Requirement: Löschen nur wenn unbenutzt oder mit klarer Folge
Das System MUST das Löschen eines Provider-Eintrags verweigern oder die abhängigen Team-Verbindungen ungültig machen, sodass kein Aufruf mit verwaistem Eintrag und API-Key erfolgt. Die Admin-UI MUST den Zustand verständlich machen.

#### Scenario: Löschen bei gebundenem Team
- **WHEN** mindestens ein Team diesen Eintrag gewählt hat und der Admin löscht
- **THEN** verhindert das System stille Aufrufe mit der alten Base-URL oder meldet die betroffenen Teams und entfernt die Bindung nach dokumentierter Regel

### Requirement: Migration der globalen Base-URL
Beim Upgrade MUST das System aus der bisherigen `wiki.base_url` und den Team-Provider-Typen Provider-Einträge erzeugen und Team-Verbindungen darauf umbiegen, sodass bestehende Keys weiter funktionieren.

#### Scenario: Bestehende Outline-Teams
- **WHEN** die Instanz eine gültige `wiki.base_url` und Teams mit Provider Outline hatte
- **THEN** existiert nach der Migration mindestens ein Eintrag mit dieser URL und Typ Outline, und die Teams verweisen darauf
