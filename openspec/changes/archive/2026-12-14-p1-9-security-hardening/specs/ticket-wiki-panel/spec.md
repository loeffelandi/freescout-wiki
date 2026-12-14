# Spec Delta

## ADDED Requirements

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
Wird eine Konversation in FreeScout gelöscht, MUST das System alle zugehörigen Wiki-Verknüpfungen, zwischengespeicherten Suchergebnisse und Kunden-Share-Merker (`wiki_share_sends`) dieser Konversation ebenfalls entfernen.

#### Scenario: Konversation gelöscht
- **WHEN** ein Ticket mit gespeicherten Wiki-Verknüpfungen, Such-Cache-Einträgen und Kunden-Share-Merkern gelöscht wird
- **THEN** verbleiben weder Verknüpfungs-, Such-Cache- noch Share-Merker-Zeilen (inklusive gespeicherter Mail-Suchbegriffe) für dieses Ticket in der Datenbank

### Requirement: Seitenaufruf ohne N+1-Baum-Abfragen
Die Prüfung der Entwurf-Fähigkeit beim Laden der Ticket-Sidebar MUST im freien Modus keine Dokumentlisten aller Collections abrufen und MUST das Prüfergebnis pro Team kurzzeitig zwischenspeichern, sodass der Seitenaufruf nicht durch N+1-Provider-Abfragen verzögert wird.

#### Scenario: Ticket-Seitenaufruf im freien Entwurf-Modus
- **WHEN** ein Agent ein Ticket öffnet und sein Team im freien Entwurf-Modus mit mehreren Collections konfiguriert ist
- **THEN** ermittelt das System die Entwurf-Fähigkeit ohne `documents.list`-Abfragen pro Collection und bedient wiederholte Seitenaufrufe innerhalb des Cache-Fensters ohne erneuten Provider-Aufruf
