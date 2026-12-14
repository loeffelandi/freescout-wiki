# 4. KI-Antwort ist optional

Date: 2026-12-14

## Status

Accepted

Baut auf [3. Volltext ohne eigenen Index](0003-volltext-ohne-eigenen-index.md)

## Kontext

Eine Antwort aus den Treffern braucht ein Sprachmodell. Suche, Lesen, Verknüpfen, Entwurf und Share brauchen es nicht.

## Entscheidung

Ein KI-Endpunkt ist eine Modul-Einstellung. Ohne ihn ist die Sidebar nur die Volltextsuche. Mit ihm formt das Modell die Frage in kurze Suchbegriffe und antwortet nur aus den Treffern des Team-Schlüssels.

Verworfen:

- Die KI fest einzubauen, sodass ohne Endpunkt keine Sidebar sinnvoll ist.
- Das FreeScout-AI-Modul aufzurufen. Es schreibt Entwürfe und Zusammenfassungen und hat keinen Haken, um ein Wiki zu befragen.

Was das Fragefeld tut, steht in der OpenSpec `wiki-ask`.

## Konsequenzen

- Der Endpunkt, der Schlüssel und das Modell liegen in diesem Modul.
- Dieselbe Suche bleibt die Quelle. Das Modell reiht die Dokumente nicht neu.
