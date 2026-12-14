# Tasks

## 1. Transport und Vertrag

- [x] 1.1 `HttpTransport`/`CurlHttpTransport` um `requestJson` (Methode, URL, Authorization-Header, optional Body) erweitern; HTTPS-Zwang, No-Redirect und Timeouts beibehalten; FakeHttp anpassen und `tests/curl_transport_test.php` um GET/Nicht-Bearer erweitern, `bash tests/run.sh` grün
- [x] 1.2 `KnowledgeProvider` um `isBeta()` und `maturityNote()` ergänzen; Outline `false`/leer; Fake-Provider anpassen; Registry-Test bestätigt Outline nicht beta

## 2. Docmost (Beta)

- [x] 2.1 `Knowledge/Docmost/` Client+Provider: Verbindung, Suche, Lesen, Baum, Entwurf, Share mit `searchIndexing=false` ohne Frist; FakeHttp-Unit-Test für search/read/share grün
- [x] 2.2 Docmost-Renderer (Markdown→Purify) und Klasse `wiki-provider-docmost`; Assertion auf bereinigtes HTML ohne Outline-Klasse
- [x] 2.3 Share-Warnpfad ohne wirksame Tagesfrist verdrahten und Unit-/UI-Hinweis prüfen (kein Tag-Picker als wirksame Frist)

## 3. BookStack (Beta)

- [x] 3.1 `Knowledge/BookStack/` Client+Provider: Token-Auth `id:secret`, Suche/Lesen/Baum/Entwurf, `supportsCustomerLink=false`; FakeHttp-Test grün
- [x] 3.2 BookStack-Renderer (HTML/Markdown→Purify) und Klasse `wiki-provider-bookstack`; Test bestätigt keine Share-Unterstützung

## 4. Confluence Cloud (Beta)

- [x] 4.1 `Knowledge/Confluence/` Client+Provider: Basic `email:token`, CQL-Suche, Pages lesen/Draft anlegen, Baum, `supportsCustomerLink=false`; FakeHttp-Test grün
- [x] 4.2 Confluence-Renderer (View-/Export-HTML→Purify, Fallback escaped) und Klasse `wiki-provider-confluence`; Test bestätigt Reader-Klasse

## 5. Registry, UI und Doku

- [x] 5.1 Docmost/BookStack/Confluence in `WikiServiceProvider` registrieren; `ProviderRegistry`-Test zeigt vier IDs und Beta-Labels
- [x] 5.2 Team-Edit: Credential-Hinweise und Beta/Enterprise-Texte je Provider; manuell bzw. View-Assertion, dass BookStack/Confluence/Docmost-Hinweise erscheinen
- [x] 5.3 `docs/providers.md` mit Vertrag, Formaten, Lücken und Call for support anlegen; README/CONTRIBUTING verlinken; Datei existiert und verlinkt
- [x] 5.4 Kurzen ADR „Beta-Provider ungetestet“ mit adr-tools anlegen und in der ADR-Liste sichtbar machen

## 6. Integration

- [x] 6.1 Gesamte Suite `bash tests/run.sh` grün; Outline-Verhalten unverändert

## Workflow follow-up

- Nach Review: Change archivieren und Specs syncen, wenn das Projekt das verlangt.
- Community-Feedback zu Live-Instanzen in Folge-Changes nachziehen.
