# Spec Delta

## ADDED Requirements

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

### Requirement: Base-URL bleibt instanzweit
Die Basis-URL MUST weiterhin einmal für die Instanz gelten und für den gewählten Provider dieselbe Host-URL sein. Das System MUST NOT in diesem Change eine eigene Base-URL pro Team einführen.

#### Scenario: Eine URL für alle Teams
- **WHEN** zwei Teams unterschiedliche Provider gewählt haben
- **THEN** nutzen beide dieselbe konfigurierte Instanz-Base-URL
