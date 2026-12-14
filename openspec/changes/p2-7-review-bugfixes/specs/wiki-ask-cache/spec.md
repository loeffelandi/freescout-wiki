# Spec Delta

## ADDED Requirements

### Requirement: Transiente Wiki-Suchfehler werden nicht als „nichts gefunden“ gecacht
Liefert die Wiki-Suche während „Wiki fragen“ keine Treffer und trat dabei mindestens ein Provider-Suchfehler auf, MUST das System die Antwort „keine passenden Artikel gefunden“ NOT im serverseitigen Cache speichern.

#### Scenario: Wiki-Endpunkt antwortet kurzzeitig mit Fehler
- **WHEN** ein Agent eine Frage absendet, die Wiki-API mit einem Timeout oder HTTP-502-Fehler antwortet und daher null Treffer vorliegen
- **THEN** legt das System keinen Cache-Eintrag in `wiki_ask_cache` an, sodass ein erneuter Versuch nach Wiederherstellung der Wiki-API eine frische Suche ausführt

#### Scenario: Erfolgreiche Suche ohne Treffer bleibt erlaubt
- **WHEN** alle konfigurierten Wiki-Verbindungen ohne Fehler antworten und null Treffer zurückgeben
- **THEN** darf das System das Ergebnis wie bisher verarbeiten

### Requirement: Scope-Hash invalidiert Cache bei Wechsel der Provider-Konfiguration
Der `scope_hash` eines Wiki-Ask-Cache-Eintrags MUST neben den Team- und Postfach-IDs auch die jeweils effektive Provider-Konfiguration (`provider_config_id` bzw. Provider-Typ und Basis-URL) jeder Verbindung einbeziehen. Wird ein Team oder Postfach auf eine andere Wiki-Instanz umgestellt, MUST das System veraltete Antworten der früheren Instanz nicht mehr als Cache-Treffer für dieses Ticket ausliefern.

#### Scenario: Team oder Postfach wechselt auf eine andere Wiki-Instanz
- **WHEN** für ein Ticket eine gecachte Wiki-Ask-Antwort aus Instanz A existiert und ein Admin das zugehörige Team oder Postfach danach auf Provider-Eintrag B umstellt
- **THEN** ergibt sich ein neuer `scope_hash`, sodass der Agent beim nächsten Öffnen oder Fragen keine veraltete Antwort von Instanz A erhält
