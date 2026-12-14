# team-wiki-access Specification

## Purpose

Ein FreeScout-Team sieht die Dokumente einer Gruppe, weil ein Service-Account nur in dieser Gruppe Mitglied ist.

## Requirements

### Requirement: Verbindung am Team
Das System MUST am Team einen Verweis auf einen angelegten Provider-Eintrag und den API-Schlüssel des Service-Accounts verschlüsselt speichern. Die Base-URL MUST aus dem gewählten Provider-Eintrag kommen und MUST NOT als globale Instanz-URL für alle Teams gelten. Der Service-Account MUST NOT ein FreeScout-Benutzer oder Team-Mitglied werden. Eingaben im API-Key-Feld, die wie eine URL aussehen, MUST beim Speichern abgelehnt werden.

#### Scenario: Speichern
- **WHEN** ein Admin am Team einen angelegten Provider-Eintrag und einen API-Schlüssel speichert
- **THEN** gelten Eintrag (Typ + Base-URL) und Schlüssel für Agenten in diesem Team

#### Scenario: Kein FreeScout-Benutzer
- **WHEN** der Schlüssel gespeichert wird
- **THEN** entsteht kein Benutzer und keine Team-Mitgliedschaft

#### Scenario: Unvollständige Verbindung
- **WHEN** ein Admin speichert, ohne Provider-Eintrag oder Schlüssel
- **THEN** lehnt das System das Speichern ab

#### Scenario: URL im API-Key-Feld abgelehnt
- **WHEN** ein Admin eine `https://`-URL statt eines API-Schlüssels in das API-Key-Feld einträgt und speichert
- **THEN** lehnt das System das Speichern mit einer verständlichen Fehlermeldung ab

#### Scenario: Unbekannter Eintrag abgelehnt
- **WHEN** ein Admin eine ID speichert, die keinem Provider-Eintrag entspricht
- **THEN** lehnt das System das Speichern ab

### Requirement: Basis-URL erzwingt HTTPS
Die Base-URL eines Provider-Eintrags MUST beim Speichern des Eintrags und vor jedem ausgehenden Provider-Aufruf mit `https://` beginnen. Nicht-HTTPS-URLs MUST abgelehnt werden und MUST NOT für ausgehende Aufrufe mit einem API-Schlüssel verwendet werden.

#### Scenario: HTTP-URL beim Speichern abgelehnt
- **WHEN** ein Admin eine Base-URL mit `http://` am Provider-Eintrag speichern will
- **THEN** lehnt das System das Speichern ab und übernimmt die URL nicht

#### Scenario: Ungültige Basis-URL zur Laufzeit blockiert
- **WHEN** am gewählten Provider-Eintrag eine Base-URL ohne `https://`-Schema steht und eine Suche oder ein Lesezugriff startet
- **THEN** führt das System keinen ausgehenden Aufruf mit dem API-Schlüssel aus und meldet einen Konfigurationsfehler

### Requirement: Strenges Entschlüsseln ohne Rohwert-Fallback
Gespeicherte API-Schlüssel MUST ohne PHP-Objekt-Deserialisierung entschlüsselt werden. Schlägt die Entschlüsselung fehl, MUST der Schlüssel als ungültig gelten und MUST NOT als Rohwert an einen Provider gesendet werden.

#### Scenario: Korrupter oder fremd verschlüsselter Schlüssel
- **WHEN** ein gespeicherter Team-Schlüssel wegen geänderten `APP_KEY` oder beschädigter Daten nicht entschlüsselt werden kann
- **THEN** liefert das Laden der Team-Verbindung keinen Schlüssel zurück und es geht kein Request mit dem Ciphertext raus

#### Scenario: Unverschlüsselter Klartext in der Datenbank
- **WHEN** im Team-Metafeld ein unverschlüsselter Klartext-String statt eines verschlüsselten Payloads steht
- **THEN** akzeptiert das System den Wert nicht still als gültigen Schlüssel

### Requirement: Suche folgt den Teams
Das System MUST mit den Schlüsseln der Teams suchen, in denen der Agent ist. Mehrere Teams MUST die Vereinigung ergeben. Ohne zugeordnetes Team MUST er keine internen Dokumente sehen. Ein Team ohne gültigen Schlüssel MUST die anderen Teams nicht leer machen.

#### Scenario: Ein Team
- **WHEN** der Agent nur in Human Resources ist
- **THEN** stammen Treffer nur aus dem Schlüssel dieses Teams

#### Scenario: Zwei Teams
- **WHEN** der Agent in zwei Teams mit Schlüssel ist
- **THEN** sieht er die Vereinigung der Treffer

#### Scenario: Ein Schlüssel schlägt fehl
- **WHEN** von zwei Team-Schlüsseln einer die Wissensbasis nicht erreicht
- **THEN** zeigt das System die Treffer des anderen Teams und den Fehler des ausgefallenen Teams

#### Scenario: Kein Team
- **WHEN** der Agent in keinem Team mit gespeicherter Verbindung ist
- **THEN** gibt es keine internen Dokumente

### Requirement: Schlüssel bleibt serverseitig
Das System MUST den API-Schlüssel nicht an den Browser ausliefern und MUST sowohl skalare Schlüsselparameter als auch strukturierte Verbindungs- und Parameter-Arrays, die entschlüsselte Wiki- oder KI-Schlüssel enthalten, vor dem Erscheinen in Exception-Stack-Traces und Fehlerlogs schützen.

#### Scenario: Seitenaufruf
- **WHEN** ein Agent ein Ticket öffnet
- **THEN** enthält die Antwort an den Browser keinen API-Schlüssel

#### Scenario: Ausnahme bei Provider-Aufruf
- **WHEN** während eines Provider-Aufrufs eine unerwartete Ausnahme geloggt wird
- **THEN** enthält der geloggte Stack-Trace weder den vollständigen API-Schlüssel noch dessen Prefix

#### Scenario: Ausnahme in einem Hilfsaufruf mit Verbindungs- oder Parameter-Array
- **WHEN** während einer Team-, Postfach-, Entwurfs-, Share- oder Wiki-Ask-Operation, der ein Array mit entschlüsseltem Wiki- oder KI-Schlüssel übergeben wurde, eine unerwartete Ausnahme geworfen wird
- **THEN** enthält der Stack-Trace den entschlüsselten Schlüssel nicht

### Requirement: Credential-Format pro Provider
Das System MUST am Team weiterhin einen verschlüsselten API-Schlüssel speichern. Das erwartete Format MUST vom gewählten Provider abhängen: Docmost ein Bearer-API-Key; BookStack `tokenId:tokenSecret`; Confluence Cloud `email:apiToken`. Die Team-UI MUST das erwartete Format und den Beta-Status des gewählten Providers anzeigen.

#### Scenario: BookStack-Hinweis
- **WHEN** ein Admin BookStack als Provider wählt
- **THEN** zeigt die Team-Seite den Hinweis auf das Format `tokenId:tokenSecret` und den Beta-Status

#### Scenario: Confluence-Hinweis
- **WHEN** ein Admin Confluence Cloud als Provider wählt
- **THEN** zeigt die Team-Seite den Hinweis auf das Format `email:apiToken` und den Beta-Status

#### Scenario: Docmost Enterprise-Hinweis
- **WHEN** ein Admin Docmost als Provider wählt
- **THEN** zeigt die Team-Seite den Hinweis, dass offizielle API-Keys eine Enterprise-Funktion sind, und den Beta-Status

### Requirement: Team wählt nur angelegte Provider
Die Team-UI MUST nur Provider-Einträge anbieten, die in den Wiki-Einstellungen existieren. Das System MUST NOT den reinen Registry-Typ ohne Eintrag als alleinige Team-Auswahl anbieten.

#### Scenario: Kein Eintrag angelegt
- **WHEN** noch kein Provider-Eintrag existiert
- **THEN** kann das Team keine gültige Wiki-Verbindung speichern und die UI weist darauf hin

#### Scenario: Auswahl zeigt Namen
- **WHEN** zwei Einträge angelegt sind
- **THEN** sieht der Admin deren Anzeigenamen (nicht nur den Roh-Typ) in der Team-Auswahl

### Requirement: Kein Schlüssel-Reuse über Provider-Wechsel hinweg
Das System MUST einen gespeicherten Team- oder Postfach-API-Schlüssel beim Speichern oder beim Verbindungstest nur dann wiederverwenden, wenn der ausgewählte Provider-Eintrag unverändert bleibt. Wechselt ein Admin ein Team oder Postfach auf einen anderen Provider-Eintrag und lässt das Schlüsselfeld leer oder maskiert, MUST das System den Vorgang ablehnen und MUST NOT den bisherigen Schlüssel an das neue Ziel senden oder speichern.

#### Scenario: Verbindungstest mit neuem Provider-Eintrag ohne neuen Schlüssel
- **WHEN** ein Team oder Postfach an Provider-Eintrag A gebunden ist und der Admin im Modal oder Formular für Provider-Eintrag B ohne Eingabe eines neuen Schlüssels „Verbindung testen“ klickt
- **THEN** bricht das System den Test mit einer Fehlermeldung ab und sendet keinen HTTP-Request mit dem Schlüssel von Eintrag A an den Host von Eintrag B

#### Scenario: Speichern mit neuem Provider-Eintrag ohne neuen Schlüssel
- **WHEN** ein Admin ein bestehendes Team oder Postfach auf einen anderen Provider-Eintrag umhängt und das API-Key-Feld leer lässt
- **THEN** lehnt das System das Speichern ab und behält die bisherige Verbindung unverändert bei

#### Scenario: Unveränderter Provider-Eintrag behält Schlüssel
- **WHEN** ein Admin den Provider-Eintrag eines Teams oder Postfachs unverändert lässt, das API-Key-Feld leer lässt und den Entwurfsmodus ändert
- **THEN** übernimmt das System den bestehenden Schlüssel und speichert die Änderung

#### Scenario: Verbindungstest für Postfach ohne explizite Provider-ID
- **WHEN** ein Verbindungstest mit gesetzter `mailbox_id` und leerer `provider_config_id` aufgerufen wird
- **THEN** löst das System den bestehenden Provider-Eintrag dieses Postfachs analog zum Team-Fallback auf

### Requirement: Konsistente Karten-Anzeige beim Umhängen in den Wiki-Einstellungen
Wird in den Wiki-Einstellungen ein bereits an Provider-Karte A gebundenes Team oder Postfach erfolgreich an Provider-Karte B gespeichert, MUST die Oberfläche den alten Eintrag unmittelbar von Karte A entfernen, sodass das Team oder Postfach nicht doppelt angezeigt wird.

#### Scenario: Postfach wird auf anderen Provider umgehängt
- **WHEN** ein Admin auf Provider-Karte B ein mit `*` markiertes Postfach auswählt, einen neuen API-Schlüssel einträgt und speichert
- **THEN** erscheint das Postfach in der Liste von Karte B und wird gleichzeitig aus der Liste von Karte A entfernt

### Requirement: Einmalige Legacy-Migration ohne Pro-Request-Team-Scan
Das System MUST die Migration einer früheren globalen Basis-URL in benannte Provider-Einträge höchstens einmalig ausführen, sobald die Migration erfolgreich abgeschlossen ist. Nachfolgende Seitenaufrufe, API-Requests und Hintergrund-Jobs MUST NOT erneut alle Teams aus der Datenbank laden, um nach Migrationsbedarf zu suchen.

#### Scenario: Zweiter Request nach abgeschlossener Migration
- **WHEN** die Legacy-Migration bereits abgeschlossen wurde und ein weiterer HTTP-Request eintrifft
- **THEN** erkennt das System den abgeschlossenen Zustand ohne vollständige Team-Abfrage und ohne erneute Provider-Erzeugung

### Requirement: Konsistente Validierung beim Speichern der Wiki-Einstellungen
Das System MUST alle Änderungen an benannten Provider-Einträgen in den Wiki-Einstellungen vor dem Schreiben prüfen, sodass ungültige Zeilen keine halbfertigen Teiländerungen hinterlassen. Schlägt die Validierung der KI-Einstellungen fehl, MUST das System verhindern, dass ungültige KI-Felder (`wiki.ai_endpoint`, `wiki.ai_model`, `wiki.ai_provider`) dennoch gespeichert werden, und MUST Provider- und KI-Fehler gemeinsam sichtbar halten.

#### Scenario: Fehlender Anzeigename beim Bearbeiten eines Eintrags
- **WHEN** ein Admin bei einem bestehenden Provider-Eintrag den Anzeigenamen leert und speichert
- **THEN** meldet das System einen verständlichen Fehler für den fehlenden Anzeigenamen und übernimmt keine inkonsistenten Teiländerungen

#### Scenario: Provider-Fehler bleibt neben KI-Einstellungen sichtbar
- **WHEN** beim Speichern der Wiki-Einstellungen ein Provider-Eintrag eine ungültige Basis-URL hat und gleichzeitig KI-Einstellungen fehlerhaft sind
- **THEN** geht die Fehlermeldung des Provider-Eintrags nicht stillschweigend verloren

#### Scenario: Ungültige KI-Einstellungen werden nicht halbfertig gespeichert
- **WHEN** ein Admin eine KI-Basis-URL ohne Modell oder ohne API-Schlüssel speichert
- **THEN** weist das System die KI-Einstellungen mit einer Fehlermeldung zurück und persistiert die neue KI-Basis-URL nicht in den gespeicherten Optionen
