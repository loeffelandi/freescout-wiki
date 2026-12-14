# Spec Delta

## ADDED Requirements

### Requirement: Entwürfe aus Team und Postfach bleiben wählbar
Gehören zu einem Ticket Entwurfsfähigkeiten aus Team- und Postfach-Anhang, MUST das System beide Ziele anbieten, auch wenn sie denselben Provider-Eintrag teilen. Angelegt MUST nur das Ziel werden, das der Agent wählt. Entwurfsort und Veröffentlichungsregel MUST die des gewählten Anhangs sein.

#### Scenario: Zwei Ziele am selben Provider
- **WHEN** Team und Postfach am selben Provider-Eintrag Entwürfe erlauben und der Agent das Ticket öffnet
- **THEN** kann er Team oder Postfach als Ziel wählen

#### Scenario: Anlegen am Postfach-Ziel
- **WHEN** der Agent das Postfach-Ziel wählt und bestätigt
- **THEN** entsteht der Entwurf mit Entwurfsort und Veröffentlichungsregel des Postfachs und nicht die des Teams

#### Scenario: Anlegen am Team-Ziel
- **WHEN** der Agent das Team-Ziel wählt und bestätigt
- **THEN** entsteht der Entwurf mit Entwurfsort und Veröffentlichungsregel des Teams
