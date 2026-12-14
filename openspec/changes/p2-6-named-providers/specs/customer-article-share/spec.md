# Spec Delta

## MODIFIED Requirements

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
