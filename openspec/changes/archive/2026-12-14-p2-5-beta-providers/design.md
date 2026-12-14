# Design

## Context

Siehe [proposal.md](proposal.md) — Why. Heute existiert nur `OutlineProvider` in der Registry. `HttpTransport`/`CurlHttpTransport` können ausschließlich JSON-POST mit festem `Authorization: Bearer`. Team-Verbindungen speichern `provider` + verschlüsselten `api_key`; `wiki.base_url` ist instanzweit. Der Vertrag `KnowledgeProvider` deckt Suche, Lesen, Baum, Entwurf und optionalen Customer-Share ab. Specs dieses Changes: Deltas zu `knowledge-provider`, `team-wiki-access`, `customer-article-share`, `draft-placement`.

## Goals / Non-Goals

**Goals:**

- Drei Beta-Provider (Docmost, BookStack, Confluence Cloud) gegen den bestehenden Vertrag.
- Transport so erweitern, dass GET und fremde Auth-Schemata möglich sind, ohne Outline zu brechen.
- Maturity und Credential-Hinweise in Admin-UI; Tech-Doku mit Call for support.
- Unit-Tests nur mit FakeHttp / Fixtures.

**Non-Goals:**

- Live-E2E gegen echte Instanzen; CI ohne Netzwerk zu fremden Wikis.
- Per-Team Base-URL; Confluence Server/DC.
- Outline-Renderer-Parity (Notices, Mermaid, …) für Beta-Provider.
- Share-Ablauf simulieren, wenn die Wiki-API keine Frist hat.
- Session-Login-Workaround für Docmost ohne Enterprise.

## Decisions

### 1. Credentials im bestehenden `api_key`-Feld
- **Wahl:** Ein String, provider-spezifisch interpretiert (Docmost Bearer; BookStack `id:secret`; Confluence `email:token`).
- **Warum:** Keine Schema-/Meta-Migration; TeamConnection bleibt einfach.
- **Alternative:** Strukturierte Felder pro Provider — mehr UI und Speicherlogik ohne Nutzen für Beta.

### 2. Transport: `requestJson` neben `postJson`
- **Wahl:** `HttpTransport::requestJson($method, $url, $authorizationHeader, $body = null)`; `postJson` bleibt Bearer-Kurzform für Outline.
- **Warum:** BookStack/Confluence brauchen GET und andere Header; HTTPS/Timeouts/No-Redirect bleiben zentral.
- **Alternative:** Pro Provider eigener cURL — dupliziert Härtung und erschwert Fake-Tests.

### 3. Maturity am Provider
- **Wahl:** `isBeta(): bool` und `maturityNote(): string` am Vertrag (Default über schmale Basis oder Defaults in Implementierungen); Registry-Labels mit „(Beta)“.
- **Warum:** Spec verlangt sichtbare Kennzeichnung ohne hartcodierte ID-Listen in der Sidebar.
- **Alternative:** Nur Dokumentation — Admin sähe Beta in der UI nicht.

### 4. Share-Mapping
- **Docmost:** `supportsCustomerLink = true`; `searchIndexing = false`; kein `expiresAt` → eigener Warnpfad ohne Tagesfrist (siehe Spec).
- **BookStack / Confluence:** `supportsCustomerLink = false`.
- **Warum:** Entspricht dem, was die öffentlichen APIs hergeben.
- **Alternative:** Modul-seitige Frist-DB — widerruft den Link in der Wiki nicht; abgelehnt.

### 5. Renderer rudimentär
- **Docmost:** Markdown → Parsedown + Purify, Klasse `wiki-provider-docmost`.
- **BookStack:** API-HTML (bzw. Markdown-Export) → Purify, Klasse `wiki-provider-bookstack`.
- **Confluence:** bevorzugt fertiges View-/Export-HTML aus der API → Purify, Klasse `wiki-provider-confluence`; sonst Storage-Rohtext escaped.
- **Warum:** Beta braucht lesbare Anzeige, nicht Feature-Parity.
- **Alternative:** ADF/ProseMirror-Pipeline — zu schwer für ungetesteten ersten Wurf.

### 6. Base-URL bleibt instanzweit
- **Wahl:** Keine per-Team-URL in diesem Change.
- **Warum:** Spec und ADR; Beta setzt eine Host-URL voraus.
- **Alternative:** Per-Team-URL — eigener Change, wenn Multi-Host nötig wird.

### 7. Tech-Doku unter `docs/providers.md`
- **Wahl:** Vertrag, Formate, Lücken, Call for support; Verweise in README/CONTRIBUTING; kurzer ADR „Beta ungetestet“.
- **Warum:** Spec verlangt Doku; Beitragende mit Instanz-Zugriff brauchen eine Einstiegsseite.

## Risks / Trade-offs

- [Docmost API nur Enterprise] → Team-Hinweis + Doku; ohne Lizenz schlägt Connection-Test fehl.
- [Falsche Heuristik bei Schreibrechten] → Best-effort; Beta-Doku nennt die Grenze; Fake-Tests decken nur happy path.
- [Confluence Storage schwer] → HTML aus API bevorzugen; Anzeige kann unvollständig sein.
- [Eine Base-URL, mehrere Provider-Typen] → Nur sinnvoll, wenn die Instanz-URL zum gewählten Produkt passt; Admin-Hinweis in Doku/UI.
- [Ungetestet in Produktion] → Explizite Beta-Labels; Call for support; keine Stabilitätszusage.

## Migration Plan

1. Modul deployen; Registry enthält neue Provider.
2. Bestehende Outline-Teams unverändert.
3. Wer Beta nutzt: Base-URL auf Zielinstanz setzen, Provider + Credential wählen, Connection-Test.
4. Rollback: Modul-Version ohne Beta-Provider; Team-Meta mit fremder Provider-ID wäre dann ungültig — vor Rollback Provider auf Outline zurücksetzen.

## Open Questions

Keine spekrelevanten. Empirische API-Abweichungen (Share-URL-Form Docmost, BookStack-Draft-Felder) werden bei Community-Tests nachgezogen.
