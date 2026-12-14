# ticket-wiki-panel Specification

## Purpose

Am Ticket findet und liest der Agent Wiki-Dokumente seiner Teams und kann sie am Ticket behalten.

## Requirements

### Requirement: Suche beim Maileingang
Das System MUST beim Speichern einer Kundenmail je Team mit Schlüssel, dessen Mitglied das Ticket sehen darf, einmal suchen und die Treffer diesem Team speichern. Dieselbe Mail MUST dasselbe Team nicht ein zweites Mal suchen. Die Anfrage MUST aus Betreff und wenigen Wörtern dieser Mail bestehen. Signatur und zitierte Historie MUST NOT darin stehen. Ohne Mailtext MUST nur der Betreff gesucht werden. Treffer MUST Titel, Sammlung und Ausschnitt enthalten.

#### Scenario: Mail kommt an
- **WHEN** eine Kundenmail in einem Ticket gespeichert wird, das ein Mitglied eines Teams mit Schlüssel sehen darf
- **THEN** sind die Treffer dieses Teams gespeichert, bevor ein Agent das Ticket öffnet

#### Scenario: Dieselbe Mail noch einmal
- **WHEN** dieselbe Kundenmail für dasselbe Team erneut verarbeitet wird
- **THEN** gibt es nur eine Suche

#### Scenario: Nur Betreff
- **WHEN** die Kundenmail keinen Text hat
- **THEN** sucht das System nur mit dem Betreff

#### Scenario: Nichts gefunden
- **WHEN** die Suche keine Treffer hat
- **THEN** ist das gespeichert und die Sidebar sagt das und bleibt bedienbar

### Requirement: Öffnen zeigt den Stand und lädt nach
Das System MUST am Ticket eine Sidebar zeigen. Beim Öffnen MUST sie sofort die gespeicherten Treffer der Teams dieses Agenten zeigen. Dieselbe Suche MUST im Hintergrund laufen. Unveränderte Treffer MUST die Liste stehen lassen. Geänderte Treffer MUST die Liste danach ersetzen. Fehlt ein gespeicherter Stand, MUST die Sidebar bedienbar bleiben, bis die Suche zurück ist. Eine eigene Eingabe im Suchfeld MUST diese Aktualisierung nicht ersetzen.

#### Scenario: Stand liegt schon
- **WHEN** ein Agent das Ticket öffnet und für seine Teams Treffer gespeichert sind
- **THEN** sieht er diese Treffer sofort

#### Scenario: Hintergrund findet dasselbe
- **WHEN** die Suche im Hintergrund dieselben Treffer liefert
- **THEN** bleibt die sichtbare Liste unverändert

#### Scenario: Hintergrund findet etwas anderes
- **WHEN** die Suche im Hintergrund andere Treffer liefert
- **THEN** ersetzt die Sidebar die Liste danach

#### Scenario: Noch nichts gespeichert
- **WHEN** ein Agent das Ticket öffnet, bevor die Suche zum Maileingang fertig ist
- **THEN** bleibt die Sidebar bedienbar und zeigt die Treffer, sobald sie da sind

#### Scenario: Agent sucht selbst
- **WHEN** der Agent im Suchfeld einen eigenen Begriff eingegeben hat und die Hintergrundsuche zurückkommt
- **THEN** bleibt seine Trefferliste stehen

### Requirement: Suchfeld
Das System MUST ein Suchfeld anbieten. Die Eingabe MUST die bisherige Trefferliste ersetzen. Eine leere Eingabe MUST wieder die gespeicherten Treffer aus Betreff und letzter Mail zeigen.

#### Scenario: Eigener Begriff
- **WHEN** der Agent einen Begriff eingibt
- **THEN** zeigt die Sidebar nur die Treffer dieses Begriffs

#### Scenario: Feld leeren
- **WHEN** der Agent die Eingabe löscht
- **THEN** zeigt die Sidebar wieder die Treffer aus Betreff und letzter Mail

### Requirement: Lesen im Modal
Das System MUST den Artikeltext im Wiki-Modal zeigen (öffnet aus Sidebar oder Trefferliste). Es MUST den Agenten dafür nicht auf die interne Dokument-URL schicken. Schlägt das Lesen fehl, MUST der übrige Treffer stehen bleiben. Ein Klick auf den Treffer-Kasten MUST den Artikel öffnen; Aktionsbuttons am Treffer MUST davon ausgenommen bleiben.

#### Scenario: Text holen
- **WHEN** der Agent einen Treffer zum Lesen wählt
- **THEN** erscheint der Text im Modal und keine Login-Seite der Wissensbasis

#### Scenario: Lesen schlägt fehl
- **WHEN** der Provider den Text nicht liefert
- **THEN** bleibt der Treffer sichtbar und der Reader nennt den Fehler

#### Scenario: Ganzer Treffer klickbar
- **WHEN** der Agent neben Titel oder Ausschnitt auf den Treffer-Kasten klickt
- **THEN** öffnet sich derselbe Reader wie beim Titel

### Requirement: Verknüpfung nur am Ticket
Das System MUST eine Verknüpfung nur am Ticket speichern. Dieselbe Verknüpfung ein zweites Mal MUST den vorhandenen Eintrag behalten. Lösen MUST nur diesen Eintrag entfernen. Die Wissensbasis MUST unverändert bleiben.

#### Scenario: Verknüpfen
- **WHEN** der Agent einen Treffer verknüpft
- **THEN** zeigt das Ticket den Artikel, bis die Verknüpfung gelöst wird

#### Scenario: Doppelt verknüpfen
- **WHEN** der Agent denselben Artikel noch einmal verknüpft
- **THEN** gibt es weiterhin einen Eintrag

#### Scenario: Lösen
- **WHEN** der Agent die Verknüpfung löst
- **THEN** verschwindet sie am Ticket und das Dokument bleibt wie es war

### Requirement: Interne Notiz
Das System MUST auf Wunsch den Titel in eine interne Notiz schreiben. Die Notiz MUST NOT an den Kunden gehen und MUST NOT die interne Dokument-URL enthalten.

#### Scenario: Notiz
- **WHEN** der Agent für einen Treffer eine interne Notiz anlegt
- **THEN** enthält die Notiz den Titel, der Kunde erhält keine Mail, und die Notiz enthält keine interne Dokument-URL

### Requirement: Fremdes Ticket
Das System MUST die Sidebar nur zeigen, wenn der Agent das Ticket sehen darf.

#### Scenario: Kein Zugriff auf die Mailbox
- **WHEN** ein Agent die Sidebar eines Tickets abruft, das er nicht sehen darf
- **THEN** liefert das System keine Treffer und keine Dokumenttexte

### Requirement: Lesen als Provider-HTML im Modal
Das System MUST den Artikeltext im Wiki-Modal als vom Team-Provider gerendertes HTML zeigen. Es MUST den Agenten dafür nicht auf die interne Dokument-URL schicken. Schlägt das Lesen fehl, MUST der übrige Treffer stehen bleiben. Roh-Markdown MUST NOT als Anzeigetext dienen, wenn der Provider HTML liefert. Mermaid im Artikel MUST clientseitig aus dem Modul-Asset gerendert werden.

#### Scenario: Treffer lesen
- **WHEN** der Agent einen Treffer zum Lesen wählt
- **THEN** erscheint gerendertes HTML im Modal und keine Login-Seite der Wissensbasis

#### Scenario: Lesen schlägt fehl
- **WHEN** das Lesen fehlschlägt
- **THEN** bleibt der Treffer sichtbar und der Reader nennt den Fehler

#### Scenario: Provider-Stil am Reader
- **WHEN** das HTML vom Provider kommt
- **THEN** trägt der Reader die Stilklasse dieses Providers

#### Scenario: Mermaid im Modal
- **WHEN** das HTML einen Mermaid-Container enthält
- **THEN** lädt der Client Mermaid vom Modul-Public-Pfad und zeichnet das Diagramm

### Requirement: In Outline öffnen
Das System MUST im Modal und an Treffern einen Outline-Öffnen-Control anbieten, der das Dokument in Outline in einem neuen Tab öffnet, sobald eine absolute Outline-URL bekannt ist.

#### Scenario: Outline-Button nach erfolgreichem Lesen
- **WHEN** das Lesen erfolgreich war und eine Outline-URL vorliegt
- **THEN** ist der Outline-Control bedienbar und öffnet diese URL in einem neuen Tab

#### Scenario: Keine Outline-URL
- **WHEN** das Lesen keine Outline-URL liefert
- **THEN** bleibt der Outline-Control im Reader verborgen

### Requirement: Reader- und Treffer-Aktionen
Das System MUST an Treffern und im Reader-Kopf Aktionen für Verknüpfen, interne Notiz und Outline anbieten. In der Trefferliste MUST Verknüpfen und Notiz beschriftet sein. Icon-only-Controls MUST einen sofortigen Hover-Hinweis haben.

#### Scenario: Aktionen am Treffer
- **WHEN** ein Treffer in Sidebar oder Modal-Liste erscheint
- **THEN** sind Verknüpfen und Notiz mit Icon und Kurzlabel bedienbar

#### Scenario: Aktionen im Reader
- **WHEN** ein Artikel erfolgreich geladen wurde
- **THEN** sind Verknüpfen, Notiz und Outline im Reader-Kopf bedienbar

### Requirement: Wiki-Knopf im Editor
Das System MUST in der Summernote-Toolbar von Antwort und interner Notiz einen Wiki-Knopf anbieten, sobald die Wiki-Sidebar am Ticket verfügbar ist. Der Knopf MUST ein Icon und einen sofortigen Hover-Hinweis haben. Ohne Wiki-Zugang MUST der Knopf fehlen. Das Einfügen in der Kundenantwort folgt `customer-article-share`; in der Notiz bleibt der Deep-Link-Pfad.

#### Scenario: Knopf in der Notiz sichtbar
- **WHEN** ein Agent ein Ticket mit Wiki-Sidebar öffnet und den Notiz-Editor nutzt
- **THEN** erscheint in der Editor-Toolbar ein Wiki-Knopf mit Hover-Text

#### Scenario: Knopf in der Antwort sichtbar
- **WHEN** der Agent in denselben Editor zur Kundenantwort wechselt
- **THEN** bleibt der Wiki-Knopf sichtbar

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

### Requirement: Validierung von Verknüpfungen und Outline-URLs
Das System MUST beim Speichern von Verknüpfungen einen registrierten Provider sowie eine nicht-leere Dokument-ID verlangen und gespeicherte bzw. gerenderte Dokument-URLs auf relative Pfade oder `https://`-URLs derselben Origin wie die konfigurierte Basis-URL beschränken.

#### Scenario: Ungültige oder leere Verknüpfung abgelehnt
- **WHEN** ein Request zum Verknüpfen einen unbekannten Provider oder eine leere Dokument-ID sendet
- **THEN** lehnt das System den Request ab und legt keinen Eintrag an

#### Scenario: Fremde Domain oder unsicheres Schema verworfen
- **WHEN** eine Dokument-URL `javascript:alert(1)` oder eine fremde Domain statt der konfigurierten Wiki-Basis-URL enthält
- **THEN** übernimmt das System diese URL nicht und erzeugt keinen Link auf das fremde Ziel

### Requirement: Multi-Team-Lesefallback für verknüpfte Dokumente
Wenn ein Agent ein verknüpftes Dokument oder einen Deep-Link ohne spezifische Team-Zuordnung (`team_id = 0`) öffnet, MUST das System alle seine Team-Verbindungen für diesen Provider der Reihe nach versuchen, bis ein Team Leserecht hat oder alle Versuche fehlschlagen.

#### Scenario: Dokument nur im zweiten Team lesbar
- **WHEN** ein Agent Mitglied in Team A und Team B ist, das verknüpfte Dokument nur für Team B freigegeben ist und mit `team_id = 0` geöffnet wird
- **THEN** versucht das System nach dem Fehlschlag von Team A automatisch Team B und zeigt das Dokument an

#### Scenario: Kein Team hat Leserecht
- **WHEN** keines der Teams des Agenten das angefragte Dokument lesen darf
- **THEN** meldet der Reader einen Lesefehler und gibt keine fremden Inhalte zurück

### Requirement: Bereinigung bei gelöschtem Ticket
Wird eine Konversation in FreeScout gelöscht, MUST das System alle zugehörigen Wiki-Verknüpfungen, zwischengespeicherten Suchergebnisse, Wiki-Ask-Cache-Einträge (`wiki_ask_cache`) und Kunden-Share-Merker (`wiki_share_sends`) dieser Konversation ebenfalls entfernen.

#### Scenario: Konversation gelöscht
- **WHEN** ein Ticket mit gespeicherten Wiki-Verknüpfungen, Such-Cache-Einträgen, Wiki-Ask-Cache-Einträgen und Kunden-Share-Merkern gelöscht wird
- **THEN** verbleiben weder Verknüpfungs-, Such-Cache-, Wiki-Ask-Cache- noch Share-Merker-Zeilen (inklusive gespeicherter Mail-Suchbegriffe und Antworten) für dieses Ticket in der Datenbank

### Requirement: Seitenaufruf ohne N+1-Baum-Abfragen
Die Prüfung der Entwurf-Fähigkeit beim Laden der Ticket-Sidebar MUST im freien Modus keine Dokumentlisten aller Collections abrufen und MUST das Prüfergebnis pro Team kurzzeitig zwischenspeichern, sodass der Seitenaufruf nicht durch N+1-Provider-Abfragen verzögert wird.

#### Scenario: Ticket-Seitenaufruf im freien Entwurf-Modus
- **WHEN** ein Agent ein Ticket öffnet und sein Team im freien Entwurf-Modus mit mehreren Collections konfiguriert ist
- **THEN** ermittelt das System die Entwurf-Fähigkeit ohne `documents.list`-Abfragen pro Collection und bedient wiederholte Seitenaufrufe innerhalb des Cache-Fensters ohne erneuten Provider-Aufruf

### Requirement: Origin-korrekte Auflösung bei Entwurfsabschluss und Mailbox-Quellenklicks
Wenn ein Agent über mehrere Team- oder Postfach-Verbindungen auf unterschiedliche Basis-URLs desselben Provider-Typs zugreift, MUST der nach einer Entwurfserstellung zurückgegebene Verknüpfungseintrag die Basis-URL der genutzten Verbindung enthalten, damit der „Öffnen in …“-Link auf der richtigen Instanz landet. Ein Klick auf eine Quellenangabe in „Wiki fragen“ MUST sowohl `team_id` als auch `mailbox_id` an den Reader übergeben.

#### Scenario: Entwurf wird auf zweiter Wiki-Instanz angelegt
- **WHEN** ein Agent einen Wiki-Entwurf über ein Team oder Postfach anlegt, das auf eine zweite Wiki-Instanz zeigt
- **THEN** liefert die Antwort die Basis-URL dieser Instanz mit und der anschließende Öffnen-Link verweist auf die richtige Origin

#### Scenario: Quellenklick in „Wiki fragen“ stammt aus Postfach-Verbindung
- **WHEN** ein Ticket eine Postfach-Verbindung auf Instanz A und eine Team-Verbindung desselben Providers auf Instanz B besitzt und der Agent in „Wiki fragen“ eine Quelle aus Instanz A anklickt
- **THEN** übermittelt der Client die `mailbox_id` der Quelle an den Lese-Endpunkt und öffnet das Dokument von Instanz A

### Requirement: Eingabe-Begrenzung und vollständige KI-Prüfung an Ticket-Endpunkten
Das System MUST optionale Sammlungsnamen beim Verknüpfen und Anlegen interner Notizen auf höchstens 255 Zeichen begrenzen, damit Datenbank-Schreibvorgänge nicht mit einem Serverfehler abbrechen. Bei „Wiki fragen“ MUST das System die Länge der abgeschickten Frage begrenzen und vor dem ersten KI-HTTP-Aufruf prüfen, dass Modell und entschlüsselter API-Schlüssel vorhanden sind.

#### Scenario: Überlanger Sammlungsname beim Verknüpfen oder in Notiz
- **WHEN** ein Request zum Verknüpfen oder Erstellen einer Notiz einen Sammlungsnamen mit mehr als 255 Zeichen übermittelt
- **THEN** kürzt das System den Wert sicher auf maximal 255 Zeichen und speichert den Eintrag ohne Serverfehler

#### Scenario: Unvollständige KI-Konfiguration bricht vor HTTP-Aufruf ab
- **WHEN** ein KI-Endpunkt gesetzt ist, aber das Modell fehlt oder der gespeicherte KI-Schlüssel nicht entschlüsselt werden kann, und ein Agent eine Frage absendet
- **THEN** liefert das System sofort einen Konfigurationsfehler zurück und sendet keinen Request mit leerem Bearer-Token

### Requirement: Entprellte Suche und Schutz vor überholten Antworten im Ticket-Frontend
Die Live-Suche in Sidebar und Wiki-Modal MUST schnelle Tippfolgen entprellen, statt für jeden einzelnen Tastendruck sofort eine neue Server-Anfrage auszulösen. Treffen Antworten aus parallelen Such-, Lese- oder Wiki-Ask-Anfragen zeitlich versetzt ein, MUST das Frontend veraltete Antworten verwerfen und ausschließlich die Antwort der zuletzt ausgelösten Anfrage anzeigen.

#### Scenario: Schnelle Eingabe im Suchfeld wird entprellt
- **WHEN** ein Agent innerhalb eines kurzen Tipp-Intervalls mehrere Zeichen hintereinander im Suchfeld eingibt
- **THEN** löst das Frontend erst nach Ende der Tipp-Pause eine Suchanfrage für den aktuellen Suchbegriff aus

#### Scenario: Ältere Such-, Lese- oder Ask-Antwort trifft verspätet ein
- **WHEN** Anfrage A vor Anfrage B gestartet wurde, die Antwort zu Anfrage A aber erst nach Anfrage B eintrifft
- **THEN** ignoriert das Frontend die verspätete Antwort A, beendet einen aktiven Ladezustand von B nicht vorzeitig und lässt das Ergebnis von Anfrage B unverändert stehen
