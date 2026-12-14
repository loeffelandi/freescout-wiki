# 12. Ablage fest oder frei

Date: 2026-12-14

## Status

Accepted

Löst [9. Agent wählt die Stelle im Baum](0009-agent-waehlt-die-stelle-im-baum.md) ab

Supersedes [9. Agent wählt die Stelle im Baum](0009-agent-waehlt-die-stelle-im-baum.md)

## Kontext

Ein fester Ordner für alles aus FreeScout und eine freie Wahl durch den Agenten sind zwei Arbeitsweisen. Eine Vorauswahl im selben Baum vermischt sie.

## Entscheidung

Am FreeScout-Team gibt es eine Einstellung mit zwei Werten.

- Fest: der Admin nennt die Stelle. Jeder Entwurf dieses Teams landet dort. Der Agent sieht keinen Baum.
- Frei: der Agent wählt beim Anlegen eine Stelle, die der Team-Schlüssel bearbeiten darf.

Verworfen:

- Die Admin-Stelle nur als Vorauswahl im Baum, den der Agent danach noch ändern kann.
- Den Baum aller lesbaren Dokumente. Lesen ist nicht schreiben.

Was die beiden Wege tun, steht in den OpenSpecs `team-wiki-access` und `ticket-wiki-panel`.

## Konsequenzen

- Im festen Modus fehlt ohne Stelle oder ohne Schreibrecht der Entwurf.
- Im freien Modus fehlt der Entwurf, wenn der Schlüssel nichts bearbeiten darf.
- Gehört der Agent zu mehreren Teams, gilt der Modus des Teams, mit dessen Schlüssel der Entwurf entsteht.
