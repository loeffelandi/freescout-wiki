# Spec Delta

## ADDED Requirements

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
