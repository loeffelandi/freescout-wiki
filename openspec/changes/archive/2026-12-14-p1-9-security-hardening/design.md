# Design

## Context

Siehe `proposal.md` für Motivation und Befunde aus dem Sicherheits- und Code-Review. Das `Wiki`-Modul läuft in FreeScout (Laravel 5.5, PHP 8.5 im Produktiv-Container, `module.json` erlaubt ab PHP 8.1) und speichert Team-Service-Account-Keys verschlüsselt in `users.meta['wiki']['api_key']`. Die bestehenden verschlüsselten Keys (`IT`, `HR`) müssen ohne Neueingabe weiter funktionieren.

## Goals / Non-Goals

**Goals:**

- Alle API-Key-Pfade gegen Transport-, Deserialisierungs-, Fallback- und Stack-Trace-Leaks härten.
- Verwaisten `wiki.admin_api_key` aus `options` entfernen und Spec-Drift in `team-wiki-access` bereinigen.
- `OutlineRenderer` und URL-Verarbeitung gegen Platzhalter-Injektion, unpurifiziertes Inline-HTML und Fremd-Origin-Links absichern.
- Multi-Team-Read-Bug, DSGVO-Löschlücke und N+1-Performance-Engpass beim Ticket-Seitenaufruf beheben.

**Non-Goals:**

- Ablösung der Laravel-`APP_KEY`-Verschlüsselung durch ein externes KMS/Vault (bleibt FreeScout-Standard).
- Umbau von `InboundSearch` auf einen asynchronen Queue-Worker (wird über kürzere cURL-Timeouts abgesichert; Queue-Entkopplung ggf. eigener Change).
- Änderung der Share- oder KI-Funktionen (`p1-4`, `p1-5`).

## Decisions

### 1. Entschlüsselung ohne Rohwert-Fallback und ohne unsicheres `unserialize()`
- **Wahl:** `TeamConnection::save()` nutzt `\Helper::encrypt()` bzw. `app('encrypter')->encryptString()` (wenn vorhanden; Fallback für Unit-Tests ohne Laravel-Container bleibt `encrypt()`), `TeamConnection::decryptKey()` nutzt `\Helper::decrypt()` (unterstützt bestehende mit `encrypt()` serialisierte Strings sicher über `allowed_classes => false`, sowie unserialisierte Strings) und gibt im `catch`-Block **immer `''`** zurück statt `$stored`.
- **Warum:** Bestehende verschlüsselte Einträge (`users.meta['wiki']['api_key']`) bleiben lesbar, während beschädigte Ciphertexte oder unverschlüsselter Klartext nie still als Bearer-Token akzeptiert oder an Outline gesendet werden.
- **Alternative verworfen:** Reines `decryptString()` ohne Abwärtskompatibilität hätte sofortige Neueingabe aller bestehenden Team-Keys erzwungen.

### 2. HTTPS-Zwang doppelt absichern (Einstellungen + Transport)
- **Wahl:**
  - `InstanceSettings::isValidBaseUrl($url)` prüft `https://` + gültigen Host (`filter_var` / `parse_url`).
  - `WikiServiceProvider` validiert `wiki.base_url` über FreeScouts Settings-Filter (`settings.before_save` bzw. Validierungsregeln in `settings.section_params`), sodass `http://` schon im UI abgewiesen wird.
  - `CurlHttpTransport::postJson()` lehnt jede URL ab, die nicht mit `https://` beginnt, und setzt explizit `CURLOPT_PROTOCOLS => CURLPROTO_HTTPS`, `CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS`, `CURLOPT_FOLLOWLOCATION => false`, `CURLOPT_MAXREDIRS => 0`, `CURLOPT_CONNECTTIMEOUT => 5`, `CURLOPT_TIMEOUT => 10`.
- **Warum:** Defense-in-Depth — selbst ein manueller DB-Eintrag oder ein fehlerhafter Aufrufer kann den Bearer-Token nicht im Klartext oder via 302-Redirect an Dritte senden, und ein hängendes Outline blockiert `fetch-emails` maximal kurz statt 30s pro Team.

### 3. Stack-Trace-Schutz über `#[SensitiveParameter]`
- **Wahl:** Alle Parameter `$apiKey` / `$teamApiKey` in `CurlHttpTransport`, `OutlineClient`, `OutlineProvider`, `KnowledgeProvider`, `DraftCreate`, `TeamConnection` bekommen das PHP-Attribut `#[SensitiveParameter]`.
- **Warum:** Im Container steht `zend.exception_ignore_args = Off` (15 Zeichen Prefix im Trace). `#[SensitiveParameter]` maskiert den Wert ab PHP 8.2 nativ als `Object(SensitiveParameterValue)` und ist unter PHP 8.1 syntaktisch gültig (Attribute seit PHP 8.0).

### 4. Zufällige Platzhalter-Nonces und durchgehende Purifizierung im `OutlineRenderer`
- **Wahl:**
  - `OutlineRenderer::toHtml()` erzeugt pro Aufruf einen kryptografischen Prefix (`'WIKIBLK'.bin2hex(random_bytes(8)).'_'`) statt statischem `WIKIBLK`.
  - Code-Fences (` ```...``` `) werden vor dem globalen `\n`-Ersatz und vor `/doc/`-Rewriting geschützt bzw. zuerst extrahiert.
  - `parseInlineMarkdown()` und `escapeOrInline()` schicken das Parsedown-Ergebnis zusätzlich durch `\Helper::purifyHtml()` (mit Erhalt von `<s>`), bevor der Wrapper-Block erzeugt wird.
  - `rewriteDocLinks()` erhält `$baseUrl` (oder nutzt `InstanceSettings::baseUrl()`) und schreibt absolute `https://.../doc/...`-Links nur dann um, wenn Scheme + Host + Port der konfigurierten `wiki.base_url` entsprechen.
- **Warum:** Eliminiert Platzhalter-Injektion/Attribut-Ausbruch vollständig, schützt gegen etwaige Parsedown-SafeMode-Bypasses und erhält Codebeispiele sowie externe Links intakt.

### 5. Origin-Bindung in `OutlineUrl` + Eingabevalidierung im Controller
- **Wahl:**
  - `OutlineUrl::absolute($baseUrl, $pathOrUrl, $documentId)` und `absoluteOutlineUrl()` in `module.js` akzeptieren absolute URLs nur, wenn Scheme `https` und Origin (`host[:port]`) identisch mit `$baseUrl` sind; sonst Rückgabe `''` (bzw. Fallback über `$documentId`).
  - `WikiTicketController::link()` prüft: Provider im `ProviderRegistry` registriert, `document_id` nicht leer und `<= 64` Zeichen, `title <= 255`, `url` über `OutlineUrl::sanitizeStoredUrl($baseUrl, $url)` bereinigt (nur relativ oder gleiche HTTPS-Origin, sonst leer).
  - `WikiTeamController::save()` prüft zusätzlich `InstanceSettings::looksLikeUrl($apiKey)` (wie `test()`).

### 6. Multi-Team-Read-Fallback ohne Rechteausweitung
- **Wahl:** `WikiTicketController::read()` sammelt über `TeamAccess::connectionsForUser($user)` die Kandidaten für `$providerId` (bevorzugt `$teamId`, wenn `> 0`, sonst alle eigenen Team-Connections dieses Providers in Reihenfolge) und liefert den ersten erfolgreichen `read()`-Treffer zurück.
- **Warum:** Verknüpfte Dokumente tragen `data-team-id="0"`. Bisher schlug der Aufruf fehl, sobald das erste Team des Agenten das Dokument nicht lesen durfte, obwohl sein zweites Team Zugriff hatte. Es werden ausschließlich Teams verwendet, in denen der Agent tatsächlich Mitglied ist.

### 7. N+1-freie Draft-Capability-Prüfung mit Kurzzeit-Cache
- **Wahl:**
  - `KnowledgeProvider` bekommt eine schlanke Methode `hasWritableCollection($baseUrl, $teamApiKey)` (oder `DraftPlacement::capability()` nutzt im Modus `free` eine flache Prüfung nur über `collections.list` statt `writableTree()`, das für jede Collection `documents.list` aufruft).
  - `TicketPanel::draftCapabilities()` cached das Ergebnis pro `team_id` + Konfigurations-Hash für z. B. 5 Minuten in Laravels Cache (Cache-Key wird beim Speichern der Team-Einstellungen in `WikiTeamController::save()` invalidiert).
- **Warum:** Spart beim Öffnen jedes Tickets alle N+1-`documents.list`-Requests ein, ohne den vollständigen Baum beim tatsächlichen Klick auf „Entwurf anlegen“ zu verändern.

### 8. DB-Cleanup & Ticket-Lösch-Hook
- **Wahl:**
  - Neue Migration `*_remove_legacy_wiki_admin_api_key.php` löscht `options.name = 'wiki.admin_api_key'`.
  - `WikiServiceProvider` registriert einen Listener auf `Conversation::deleting` (bzw. FreeScouts `conversation.deleted` Hook), der `wiki_links` und `wiki_search_cache` für die gelöschte `conversation_id` löscht.
  - Unbenutzte Datei `Support/OutlineMarkdown.php` wird entfernt.
  - `.gitattributes` / Deploy-Hinweis stellt sicher, dass `.git/`, `.agents/`, `openspec/` nicht mit falschen Besitzrechten in `/data/Modules/Wiki` landen.

## Risks / Trade-offs

- [Bestehende `users.meta`-Keys] → `\Helper::decrypt()` liest bestehende mit `encrypt()` gespeicherte Werte nahtlos; vor Deploy gezielt mit den beiden produktiven Teams (`IT`, `HR`) gegenprüfen.
- [Cache bei geänderten Outline-Rechten] → Bis zu 5 Minuten Verzögerung bei der Anzeige des „Entwurf anlegen“-Buttons; beim eigentlichen Anlegen prüft `DraftCreate::run()` weiterhin live gegen Outline (`canWritePlace()`), sodass kein unberechtigter Schreibzugriff entsteht.
- [Kürzerer cURL-Timeout (10s statt 30s)] → Sehr langsame Outline-Instanzen könnten bei großen Suchanfragen eher abbrechen; 5s Connect + 10s Total ist für interne Instanzen ein deutlich sichererer Kompromiss gegen `fetch-emails`-Stalls.
- [Migration löscht `wiki.admin_api_key` unwiderruflich] → Key wird im Code nirgends mehr gelesen; in Outline zusätzlich manuell widerrufen.

## Migration Plan

1. Änderungen im Repo `/home/andreas/apps/dev/freescout-wiki` umsetzen und komplette Testsuite ausführen.
2. Sauber ohne `.git/`, `.agents/`, `openspec/` nach `/data/Modules/Wiki/` ausrollen, `chown -R nginx:www-data /data/Modules/Wiki` setzen.
3. Migration ausführen (`docker exec -u nginx -w /www/html freescout-app php artisan module:migrate Wiki`) und Cache leeren (`freescout:clear-cache`).
4. Verifizieren: `options` hat keinen `wiki.admin_api_key` mehr; beide Team-Connections (`IT`, `HR`) entschlüsseln weiter sauber; Ticket-Sidebar, Lesen (inkl. verknüpfte Links), Entwurf-Button und Markdown-Rendering testen.
5. Alten Outline-Admin-API-Key in der Outline-Oberfläche widerrufen.

Rollback: Vorherigen Modul-Stand ausrollen und Cache leeren (Datenbank-Schema bleibt rückwärtskompatibel; gelöschte Legacy-Option wird nicht mehr benötigt).
