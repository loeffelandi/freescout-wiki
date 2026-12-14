# Proposal

## Why

Outline ist stabil angebunden, aber viele Installationen nutzen Docmost, BookStack oder Confluence. Ohne Provider im Modul fehlt die Anbindung. Die öffentlichen API-Dokus reichen für einen rudimentären Bau; echte Instanzen zum Testen fehlen hier. Deshalb Beta-Provider aus der Doku, klar als ungetestet markiert, mit Tech-Doku und Aufruf an Leute mit Zugriff.

## What Changes

- Drei neue Knowledge-Provider: **Docmost**, **BookStack**, **Confluence Cloud**, registriert und am Team wählbar.
- Jeder neue Provider ist als **Beta / ungetestet** gekennzeichnet (Label und Admin-Hinweis).
- HTTP-Transport unterstützt neben Bearer-POST auch GET und andere Authorization-Header (für BookStack-Token und Confluence Basic Auth).
- Credential-Formate im bestehenden Team-`api_key`-Feld: Docmost Bearer-Key; BookStack `tokenId:tokenSecret`; Confluence `email:apiToken`.
- Customer-Share: Docmost mit noindex, **ohne** API-Ablauffrist; BookStack und Confluence ohne Customer-Share (`supportsCustomerLink = false`).
- Tech-Doku (`docs/providers.md`) erklärt Vertrag, Formate, Lücken und bittet um Tests/PRs.
- Outline bleibt der stabile Default; bestehende Outline-Anforderungen bleiben.

## Capabilities

### New Capabilities

Keine. Die neuen Anbieter sind Instanzen der bestehenden Provider-Fähigkeit.

### Modified Capabilities

- `knowledge-provider`: „Nur Outline“ aufheben; Beta-Provider Docmost/BookStack/Confluence Cloud; Maturity sichtbar; Transport um GET und konfigurierbaren Auth-Header; rudimentäres Rendering pro Beta-Provider.
- `team-wiki-access`: Mehrere Provider wählbar; Credential-Hinweise und Beta-Hinweis in der Team-UI; Base-URL bleibt instanzweit.
- `customer-article-share`: Share-Verhalten für Provider ohne Ablauffrist (Docmost) und ohne Share-API (BookStack/Confluence).
- `draft-placement`: Best-effort-Entwürfe, wenn die Wiki-API keinen echten Draft-Status hat.

## Impact

- Code unter `Knowledge/` (Client/Provider/Renderer pro Vendor), `CurlHttpTransport`/`HttpTransport`, `ProviderRegistry`/`WikiServiceProvider`, Team-Edit-Views/Hilfetexte, Unit-Tests mit FakeHttp.
- Dokumentation: `docs/providers.md`, Verweise in README/CONTRIBUTING.
- Keine Live-E2E gegen echte Wikis in CI; keine per-Team Base-URL; kein Confluence Server/DC.
