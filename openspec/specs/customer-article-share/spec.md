# customer-article-share Specification

## Purpose

Ein Kunde erhält einen Artikel nur als öffentlichen Link. Vorhandene Freigaben bleiben. Neue sind befristet und ohne Suchmaschinen-Index.

## Requirements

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

### Requirement: Same-Origin-HTTPS-Prüfung für Share-URLs und Merker
Das System MUST Share-URLs beim Speichern, Einfügen in den Antwort-Editor, Rendern in der Sidebar sowie beim Erkennen in gespeicherten ausgehenden Nachrichten (`conversation.user_replied` und `conversation.created_by_user`) auf `https://`-URLs derselben Origin wie die Base-URL des zugehörigen Provider-Eintrags beschränken. Fremde Domains, `http://` oder unsichere Schemata MUST NOT als gesendeter Wiki-Share gespeichert oder in den Editor eingefügt werden.

#### Scenario: Fremde Share-URL in Kundenantwort ignoriert
- **WHEN** eine Kundenantwort eine externe URL wie `https://other.example/s/abc123` oder `http://knowledge.example/s/abc123` enthält
- **THEN** legt das System dafür keinen Eintrag in `wiki_share_sends` an

#### Scenario: Eigene HTTPS-Share-URL erkannt
- **WHEN** eine gespeicherte Kundenantwort oder ein neu erstelltes ausgehendes Ticket eine `https://`-Share-URL derselben Origin wie die Base-URL des Team-Provider-Eintrags enthält
- **THEN** speichert das System den Merker in `wiki_share_sends` mit begrenzten Feldlängen und zeigt ihn in der Sidebar an

### Requirement: Multi-Team-Fallback und Fehlertransparenz beim Teilen
Bei mehreren Team-Verbindungen MUST das System Shares ohne eindeutige `team_id` über alle Verbindungen des Agenten prüfen (jeweils mit Base-URL und Typ des Provider-Eintrags). Schlagen alle mit Zugriffs-, Auth- oder Transportfehler fehl, MUST ein Fehler zurück und MUST NOT der Dialog zum Neuanlegen gezeigt werden.

#### Scenario: Aktiver Share liegt im zweiten Team
- **WHEN** ein Agent in Team A und Team B ist, das Dokument nur über Team B erreichbar ist und mit `team_id = 0` geteilt wird
- **THEN** prüft das System nach dem Fehlschlag von Team A automatisch Team B und nutzt dessen Verbindung

#### Scenario: Fehler bei der Share-Prüfung wird gemeldet
- **WHEN** der Provider bei der Prüfung auf bestehende Shares mit einem Authentifizierungs- oder Transportfehler antwortet
- **THEN** gibt das System einen Fehler zurück und zeigt keinen „Freigabe anlegen“-Dialog an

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

### Requirement: Provider-übergreifende Erkennung von Share-URL-Pfaden
Das System MUST Kunden-Share-URLs sowohl für Outline-Pfade (`/s/…`) als auch für Docmost-Pfade (`/share/…`) derselben HTTPS-Origin erkennen. Beim Aktualisieren bestehender Ticket-Verknüpfungen MUST eine gültige Share-URL beider Formate gegenüber der internen Dokument-URL bevorzugt werden, und beim Markieren gesendeter Antworten MUST der passende Provider-Typ gespeichert werden.

#### Scenario: Docmost-Share in Kundenantwort wird als gesendet vermerkt
- **WHEN** eine gespeicherte Kundenantwort eine Same-Origin-HTTPS-URL im Format `https://docs.example/share/abc123` für ein Docmost-Team enthält
- **THEN** legt das System einen Eintrag in den gesendeten Kundenfreigaben mit Provider `docmost` an und zeigt ihn in der Ticket-Sidebar

#### Scenario: Bestehende Ticket-Verknüpfung übernimmt Docmost-Share-URL
- **WHEN** ein bereits am Ticket verknüpfter Docmost-Artikel später als Kundenfreigabe (`/share/…`) geteilt wird
- **THEN** aktualisiert das System die gespeicherte URL dieser Verknüpfung auf die Share-URL, ohne eine zweite Verknüpfung anzulegen

#### Scenario: Fremde Docmost-ähnliche URL bleibt ausgeschlossen
- **WHEN** eine Kundenantwort `https://other.example/share/abc123` von einer nicht konfigurierten Origin enthält
- **THEN** speichert das System keinen Share-Merker für diese URL
