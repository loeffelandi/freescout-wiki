# Spec Delta

## REMOVED Requirements

### Requirement: Outline ist der erste Provider
**Reason**: Outline bleibt stabil, aber Docmost, BookStack und Confluence Cloud kommen als Beta-Provider dazu.
**Migration**: Admins wählen am Team weiterhin Outline als Default; die neuen IDs `docmost`, `bookstack`, `confluence` erscheinen zusätzlich und sind als Beta gekennzeichnet.

## ADDED Requirements

### Requirement: Registrierte Beta-Provider
Das System MUST die Provider Docmost, BookStack und Confluence Cloud in der Registry anbieten. Jeder dieser Provider MUST als Beta gekennzeichnet sein. Outline MUST NOT als Beta gelten.

#### Scenario: Admin sieht Beta-Anbieter
- **WHEN** ein Admin den Provider am Team wählt
- **THEN** erscheinen Outline sowie Docmost, BookStack und Confluence Cloud, und die drei neuen sind als Beta erkennbar

#### Scenario: Outline ohne Beta
- **WHEN** Outline gewählt ist
- **THEN** trägt Outline keine Beta-Kennzeichnung

### Requirement: Beta-Provider erfüllen den Kernvertrag
Jeder Beta-Provider MUST Verbindungstest, Suche, Lesen, beschreibbaren Baum und Entwurf-Anlage über die Provider-Schnittstelle anbieten. Das System MUST diese Aufrufe nur über den am Team gewählten Provider ausführen.

#### Scenario: Suche über Docmost
- **WHEN** das Team Docmost gewählt hat und der Agent sucht
- **THEN** geht die Suche an den Docmost-Provider und nicht an Outline

#### Scenario: Lesen über BookStack
- **WHEN** das Team BookStack gewählt hat und der Agent ein Dokument öffnet
- **THEN** liefert der BookStack-Provider Titel, Körper und gerendertes HTML

### Requirement: Beta-Rendering isoliert und bereinigt
Jeder Beta-Provider MUST seinen Dokumentkörper in bereinigtes HTML umwandeln und eine eigene Reader-Stilklasse liefern. Das System MUST NOT Outline-Flavor-Rendering auf Beta-Provider anwenden.

#### Scenario: Eigene Reader-Klasse
- **WHEN** ein Beta-Provider einen Artikel rendert
- **THEN** trägt der Reader die Stilklasse dieses Providers und nicht `wiki-provider-outline`

### Requirement: Transport mit konfigurierbarem Auth und GET
Der serverseitige HTTP-Transport MUST neben JSON-POST mit Bearer-Auth auch JSON-GET und Aufrufe mit einem vom Caller gesetzten Authorization-Header unterstützen. HTTPS-Zwang, kein automatisches Folgen von Weiterleitungen und Timeouts MUST gelten.

#### Scenario: GET mit Token-Header
- **WHEN** ein Provider einen HTTPS-GET mit nicht-Bearer-Authorization ausführt
- **THEN** sendet der Transport genau diesen Header und folgt keiner Weiterleitung

#### Scenario: HTTP weiterhin abgelehnt
- **WHEN** der Transport mit einer `http://`-URL aufgerufen wird
- **THEN** bricht er vor dem Verbindungsaufbau ab und überträgt keinen Authorization-Header

### Requirement: Tech-Doku für Provider
Das Modul MUST eine Tech-Doku bereitstellen, die Vertrag, Credential-Formate, Beta-Status, bekannte Lücken und die Bitte um Tests durch Personen mit Instanz-Zugriff beschreibt.

#### Scenario: Doku erreichbar
- **WHEN** ein Beitragender die Provider-Tech-Doku öffnet
- **THEN** findet er Credential-Formate, Beta-Hinweis und Aufruf zu Tests oder PRs
