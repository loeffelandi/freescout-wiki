# Spec Delta

## Purpose

FreeScout bindet eine Open-Source-Wissensbasis an, ohne dass Sidebar und spätere Funktionen den konkreten Anbieter kennen.

## ADDED Requirements

### Requirement: Nur über den Provider
Das System MUST eine Wissensbasis nur über den Provider ansprechen, der am Team gewählt ist. Der Kern MUST den Outline-Client nicht direkt aufrufen.

#### Scenario: Outline ist nur ein Provider
- **WHEN** eine spätere Funktion sucht oder liest
- **THEN** geht der Aufruf an den Provider des Teams und nicht an eine fest verdrahtete Outline-URL im Kern

#### Scenario: Provider kann keinen Kundenlink
- **WHEN** der gewählte Provider keinen Kundenlink anbietet
- **THEN** fehlt die Funktion zum Senden und die übrigen Provider-Funktionen bleiben nutzbar

### Requirement: Outline ist der erste Provider
Das System MUST in diesem Change den Outline-Provider mitliefern und keinen weiteren Provider implementieren.

#### Scenario: Nur Outline wählbar
- **WHEN** ein Admin den Provider am Team wählt
- **THEN** ist Outline der einzige angebotene Provider
