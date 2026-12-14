# 9. Agent wählt die Stelle im Baum

Date: 2026-12-14

## Status

Löst den Ablageort in [7. Agent ohne Outline-Login](0007-agent-ohne-outline-login.md) ab

Baut auf [2. Ein Service-Account pro Team](0002-ein-service-account-pro-team.md)

Superseded by [12. Ablage fest oder frei](0012-ablage-fest-oder-frei.md)

## Kontext

Ein fester Ort am Team ist vorhersagbar. Der Agent soll den Entwurf aber dorthin legen, wo er in dieser Gruppe hingehört. Einen eigenen Outline-Login hat er nicht. Bearbeiten darf er, was der Team-Schlüssel bearbeiten darf.

## Entscheidung

Beim Anlegen zeigt die Sidebar den Baum der Collections und Dokumente, die der Team-Schlüssel bearbeiten darf. Der Agent wählt die Stelle. Eine am Team gespeicherte Collection oder Elternseite ist nur vorausgewählt.

Verworfen:

- Den Ort allein durch den Admin festzulegen.
- Den Baum aller lesbaren Dokumente zu zeigen. Lesen ist nicht schreiben.

Was der Baum tut, steht in der OpenSpec `ticket-wiki-panel`.

## Konsequenzen

- Ohne beschreibbare Stelle gibt es keinen Entwurf.
- Der Entwurf bleibt unveröffentlicht. Veröffentlichen bleibt bei jemandem mit Outline-Zugang.
