# Spec Delta

## ADDED Requirements

### Requirement: Kundenlink bevorzugt den Postfach-Schlüssel
Für ein Ticket mit Postfach- und Team-Schlüssel MUST das System beim Anlegen oder Auflösen eines Kundenlinks zuerst den Postfach-Schlüssel versuchen und danach die Team-Schlüssel. Schlägt der Postfach-Schlüssel fehl und ein Team-Schlüssel gelingt, MUST der Link aus dem Team-Schlüssel kommen. Ein fehlgeschlagener Schlüssel MUST NOT die übrigen Zugänge leer machen.

#### Scenario: Postfach-Schlüssel reicht
- **WHEN** der Agent einen Artikel teilt und der Postfach-Schlüssel teilen darf
- **THEN** entsteht oder wird der Share mit dem Postfach-Schlüssel aufgelöst

#### Scenario: Fallback auf Team
- **WHEN** der Postfach-Schlüssel nicht teilen darf oder den Artikel nicht erreicht und ein Team-Schlüssel den Share liefert
- **THEN** steht der Share-Link aus dem Team-Schlüssel in der Antwort
