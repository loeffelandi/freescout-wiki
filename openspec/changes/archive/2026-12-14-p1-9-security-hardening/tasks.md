# Tasks

## 1. Geheimnis- & Transporthärtung

- [x] 1.1 `TeamConnection::decryptKey()` ohne Rohwert-Fallback auf sicheres Entschlüsseln (`\Helper::decrypt()` mit Fallback für Tests) umstellen, `TeamConnection::save()` gegen URL-artige Keys (`InstanceSettings::looksLikeUrl`) absichern und Unit-Tests in `tests/team_connection_test.php` für korrupte/unverschlüsselte Payloads sowie URL-Ablehnung ergänzen und grün ausführen
- [x] 1.2 `InstanceSettings::isValidBaseUrl()` (`https://` + gültiger Host) einführen, in `WikiServiceProvider` (`settings.section_params` / Settings-Validierung) sowie `WikiTeamController::save()` verdrahten und mit Tests verifizieren, dass `http://`-URLs abgelehnt werden
- [x] 1.3 `CurlHttpTransport::postJson()` auf HTTPS-only (`^https://`, `CURLOPT_PROTOCOLS => CURLPROTO_HTTPS`, `CURLOPT_FOLLOWLOCATION => false`, `CURLOPT_MAXREDIRS => 0`, `CURLOPT_CONNECTTIMEOUT => 5`, `CURLOPT_TIMEOUT => 10`) härten und über einen Test gegen `http://`-URLs verifizieren
- [x] 1.4 `#[SensitiveParameter]` an allen `$apiKey`/`$teamApiKey`-Parametern (`CurlHttpTransport`, `OutlineClient`, `OutlineProvider`, `KnowledgeProvider`, `DraftCreate`, `TeamConnection`) ergänzen und per PHP-Syntaxcheck + Ausnahme-Trace-Test im Container verifizieren, dass kein Key-Prefix im Stack-Trace erscheint
- [x] 1.5 Migration `Database/Migrations/*_remove_legacy_wiki_admin_api_key.php` anlegen, die `options.name = 'wiki.admin_api_key'` entfernt, und nach Migration prüfen, dass der Eintrag in `options` nicht mehr existiert

## 2. Renderer- & URL-Härtung

- [x] 2.1 `OutlineRenderer` auf kryptografische Einmal-Platzhalter pro Aufruf umstellen, Code-Fences vor globalem `\n`-Ersatz schützen, `parseInlineMarkdown()`/`escapeOrInline()` durch `\Helper::purifyHtml()` führen und `rewriteDocLinks()` auf relative `/doc/`-Pfade sowie die konfigurierte `wiki.base_url`-Origin begrenzen; Tests in `tests/outline_markdown_test.php` für Platzhalter-Injektion (`WIKIBLK0X` in `href`), unsicheres HTML in Notices/Tabellen, `\n` in Codeblöcken und Fremd-Domain-`/doc/`-Links ergänzen und grün ausführen
- [x] 2.2 `OutlineUrl::absolute()` und `OutlineUrl::sanitizeStoredUrl()` (PHP) sowie `absoluteOutlineUrl()` (`Public/js/module.js`) auf relative Pfade und HTTPS-URLs derselben Origin wie `wiki.base_url` beschränken; Tests in `tests/wiki_link_logic_test.php` für `javascript:`-URLs und fremde Origins ergänzen und grün ausführen
- [x] 2.3 `WikiTicketController::link()` und `note()` um Eingabevalidierung (registrierter Provider, nicht-leere `document_id <= 64`, `title <= 255`, bereinigte `url`) ergänzen und mit Tests/Check verifizieren, dass leere oder manipulierte Payloads abgelehnt bzw. bereinigt werden

## 3. Zuverlässigkeit, Datenschutz & Hygiene

- [x] 3.1 Multi-Team-Read-Fallback in `WikiTicketController::read()` umsetzen, sodass bei `team_id = 0` alle Verbindungen des Agenten für den Provider der Reihe nach versucht werden, und über Test verifizieren, dass ein Dokument aus dem zweiten Team des Agenten geladen wird
- [x] 3.2 Lösch-Hook für Konversationen in `WikiServiceProvider` registrieren, der zugehörige Zeilen aus `wiki_links` und `wiki_search_cache` entfernt, und im Test/Container beim Löschen eines Test-Tickets prüfen, dass keine Restzeilen verbleiben
- [x] 3.3 Draft-Capability-Check in `DraftPlacement`/`OutlineProvider`/`TicketPanel` von N+1-`documents.list`-Calls entkoppeln (flacher `collections.list`-Check für Capability + Kurzzeit-Cache pro Team mit Invalidierung bei `WikiTeamController::save()`) und in `tests/draft_placement_test.php` über Aufrufzähler im `FakeHttpTransport`/`FakeProvider` verifizieren
- [x] 3.4 Unbenutzte Datei `Support/OutlineMarkdown.php` entfernen, Deploy-Ausschlüsse (`.git/`, `.agents/`, `openspec/`) in `.gitattributes` bzw. Doku festhalten und vollständige PHP-Testsuite im Container (`php tests/*_test.php`) grün ausführen

## 4. Integration & Deployment

- [x] 4.1 Modul ohne `.git/`, `.agents/`, `openspec/` nach `/data/Modules/Wiki` ausrollen (`chown -R nginx:www-data`), Migration + `freescout:clear-cache` als `nginx` ausführen, produktive Team-Connections (`IT`, `HR`) auf saubere Entschlüsselung prüfen und alten Outline-Admin-Key in Outline widerrufen

## 5. Nachschärfung Customer-Share & Frontend

- [x] 5.1 `#[\SensitiveParameter]` in `CustomerShare::resolve()` (und `FakeHttpTransport`) ergänzen, `WikiRetention` um `wiki_share_sends` erweitern und `conversation.created_by_user` für `ShareSentMarker` registrieren
- [x] 5.2 Share-URLs & Eingaben härten (`ShareSentMarker`, `WikiShareSend`, `WikiTicketController::share()`, `TicketPanel`, `OutlineProvider::customerLink()` mit `allowIndexing: false` & `includeChildDocuments: false`, Multi-Team-Fallback & Fehlertransparenz in `CustomerShareAction`/`CustomerShare`) und `connectionForUserTeam()` entfernen
- [x] 5.3 Frontend-Härtung in `Public/js/module.js` (`sameWikiOrigin` in `buildShareLinkHtml`, `escapeAttr` für HTML-Attribute, Fehlerfeedback in `prepareCustomerShare`, Modal-Close nach Share-Insert, gezielter `MutationObserver`), Tests ergänzen, Suite grün laufen lassen und neu nach `/data/Modules/Wiki` deployen
