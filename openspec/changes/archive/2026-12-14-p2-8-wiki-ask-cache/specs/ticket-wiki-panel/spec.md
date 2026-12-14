# Spec Delta

## MODIFIED Requirements

### Requirement: Bereinigung bei gelöschtem Ticket
Wird eine Konversation in FreeScout gelöscht, MUST das System alle zugehörigen Wiki-Verknüpfungen, zwischengespeicherten Suchergebnisse, Wiki-Ask-Cache-Einträge (`wiki_ask_cache`) und Kunden-Share-Merker (`wiki_share_sends`) dieser Konversation ebenfalls entfernen.

#### Scenario: Konversation gelöscht
- **WHEN** ein Ticket mit gespeicherten Wiki-Verknüpfungen, Such-Cache-Einträgen, Wiki-Ask-Cache-Einträgen und Kunden-Share-Merkern gelöscht wird
- **THEN** verbleiben weder Verknüpfungs-, Such-Cache-, Wiki-Ask-Cache- noch Share-Merker-Zeilen (inklusive gespeicherter Mail-Suchbegriffe und Antworten) für dieses Ticket in der Datenbank
