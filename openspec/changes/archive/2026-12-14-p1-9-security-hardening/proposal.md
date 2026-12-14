# Proposal

## Why

Ein Sicherheits- und Code-Review des `Wiki`-Moduls hat mehrere Härtungslücken aufgedeckt: fehlender HTTPS-Zwang beim Speichern und im HTTP-Transport, stiller Klartext-/Ciphertext-Fallback bei Entschlüsselungsfehlern, mögliche Key-Prefix-Leaks in PHP-Stack-Traces, ein verwaister `wiki.admin_api_key` in der Tabelle `options`, deterministische Platzhalter (`WIKIBLK0X`) mit Attribut-Ausbruch im `OutlineRenderer`, unvalidierte URLs/Parameter im `link`-Endpunkt sowie fehlende Datenbereinigung bei gelöschten Tickets und N+1-HTTP-Aufrufe pro Ticket-Seitenaufruf. Diese Punkte sollen geschlossen werden, bevor weitere Schreib- und Share-Funktionen produktiv gehen.

## What Changes

- **Geheimnis- & Transporthärtung:**
  - `wiki.base_url` beim Speichern und im HTTP-Transport strikt auf `https://` erzwingen (`CURLOPT_PROTOCOLS => CURLPROTO_HTTPS`, `CURLOPT_FOLLOWLOCATION => false`, `CURLOPT_MAXREDIRS => 0`, Connect-Timeout + begrenzter Gesamt-Timeout).
  - `TeamConnection::decryptKey()` ohne stillen Rohwert-Fallback: schlägt Entschlüsselung fehl, liefert die Methode einen leeren String statt Ciphertext/Klartext als Bearer-Token zu senden; Entschlüsselung über FreeScouts `\Helper::decrypt()` bzw. `encryptString`/`decryptString` ohne PHP-Objekt-Deserialisierung.
  - `#[SensitiveParameter]` an allen `$apiKey`/`$teamApiKey`-Parametern in Client, Transport, Providern und Draft-Helfern.
  - `WikiTeamController::save()` lehnt URL-artige Eingaben im API-Key-Feld ab (analog `test()`).
  - Einmal-Cleanup/Migration entfernt den verwaisten `options`-Eintrag `wiki.admin_api_key`; `team-wiki-access`-Spec wird von dem verworfenen Admin-Key-/Gruppen-Abschnitt bereinigt.
- **Renderer- & Link-Härtung:**
  - `OutlineRenderer` nutzt kryptografische Einmal-Platzhalter pro Aufruf (kein vorhersagbares `WIKIBLK0X`), purifiziert auch Inline-HTML in Notices/Tabellen/Tasks über `\Helper::purifyHtml()`, schützt Codeblöcke vor globalem `\n`-Ersatz und schreibt nur relative `/doc/`-Links oder Links zur konfigurierten Basis-URL um.
  - `OutlineUrl::absolute()` (PHP) und `absoluteOutlineUrl()` (JS) erlauben nur relative Pfade oder `https://`-URLs derselben Origin wie `wiki.base_url`.
  - `WikiTicketController::link()` und `note()` validieren Provider, nicht-leere `document_id`, maximale Feldlängen und bereinigen die URL.
- **Zuverlässigkeit, Datenschutz & Hygiene:**
  - Multi-Team-Fallback in `WikiTicketController::read()`: bei `team_id = 0` (verknüpfte Dokumente) werden der Reihe nach alle Team-Verbindungen des Agenten für den Provider versucht.
  - Lösch-Hook (`conversation.deleted` / Model-Event) entfernt zugehörige Zeilen aus `wiki_links` und `wiki_search_cache` (DSGVO).
  - Draft-Capability-Prüfung im Ticket-Seitenaufruf vermeidet N+1-`documents.list`-Abfragen pro Collection (leichtgewichtiger Collection-Schreibrecht-Check + kurzzeitiger Cache).
  - Unbenutzte Altdatei `Support/OutlineMarkdown.php` entfernen und Deploy-/Packaging-Ausschlüsse für `.git/`, `.agents/`, `openspec/` dokumentieren bzw. sicherstellen.

## Capabilities

### New Capabilities

Keine.

### Modified Capabilities

- `team-wiki-access`: HTTPS-Zwang für die Basis-URL, fehlertolerantes Ablehnen unentschlüsselbarer Schlüssel ohne Rohwert-Fallback, Schutz vor Key-Leaks in Stack-Traces, Entfernung des verwaisten Admin-Schlüssels und Bereinigung der Spec um den verworfenen Admin-Key-Ansatz.
- `knowledge-provider`: Härtung von HTTP-Transport (HTTPS-only, kein Redirect-Following, Timeouts) und `OutlineRenderer` (zufällige Platzhalter-Nonces, Purifizierung aller eingebetteten Blöcke, intakte Codeblöcke, Origin-gebundenes `/doc/`-Rewriting).
- `ticket-wiki-panel`: Eingabe- und Origin-Validierung für Verknüpfungen/URLs, Multi-Team-Lesefallback bei `team_id = 0`, automatische Bereinigung von Cache und Links bei gelöschten Tickets sowie N+1-freie Capability-Prüfung beim Seitenaufruf.

## Impact

- Betroffene Dateien: `Support/TeamConnection.php`, `Support/InstanceSettings.php`, `Support/OutlineUrl.php`, `Support/TicketPanel.php`, `Support/DraftPlacement.php`, `Support/DraftCreate.php`, `Support/InboundSearch.php`, `Knowledge/CurlHttpTransport.php`, `Knowledge/Outline/OutlineClient.php`, `Knowledge/Outline/OutlineProvider.php`, `Knowledge/Outline/OutlineRenderer.php`, `Http/Controllers/WikiTeamController.php`, `Http/Controllers/WikiTicketController.php`, `Providers/WikiServiceProvider.php`, `Public/js/module.js`, `Database/Migrations/`, `tests/`.
- Zu entfernen: `Support/OutlineMarkdown.php` (Dead Code) und DB-Eintrag `options.name = 'wiki.admin_api_key'`.
- Keine neuen externen Abhängigkeiten; kompatibel mit bestehenden verschlüsselten Team-Keys in `users.meta`.
