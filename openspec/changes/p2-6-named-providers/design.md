# Design

## Context

Siehe [proposal.md](proposal.md) — Why. Heute: `InstanceSettings::baseUrl()` (`wiki.base_url`) instanzweit; Team-Meta speichert `provider` (Registry-ID) + `api_key` + Draft. Alle Aufrufer (Ticket, Share, Search, Sidebar) lesen die eine Base-URL. `p2-5-beta-providers` erlaubt mehrere Registry-Typen, hält aber noch „eine Base-URL“ fest — dieser Change löst das ab.

## Goals / Non-Goals

**Goals:**

- Persistente Provider-Einträge: stabile ID, Label, Typ, HTTPS-Base-URL.
- Team bindet `provider_config_id` + eigenen Key; Runtime löst Typ und Base-URL aus dem Eintrag.
- Settings-UI: Liste/CRUD der Einträge; KI-Block unverändert.
- Migration von `wiki.base_url` + Team-`provider`.
- Same-Origin und Calls nutzen die Eintrags-URL.

**Non-Goals:**

- API-Key am Provider-Eintrag (Teams behalten eigene Keys).
- Per-Team freie Tippen der Base-URL ohne Eintrag.
- Änderungen am KI-Ask-Flow.
- Archiv von `p2-5` (nur Abhängigkeit: dessen Beta-Typen bleiben wählbar als `type`).

## Decisions

### 1. Speicherort der Einträge
- **Wahl:** JSON in FreeScout-`Option` (z. B. `wiki.provider_configs`), analog zu anderen Modul-Settings; stabile UUID pro Eintrag.
- **Warum:** Keine neue DB-Tabelle nötig; passt zu `wiki.base_url`/`wiki.ai_*`.
- **Alternative:** Eloquent-Tabelle — Overkill für wenige Einträge.

### 2. Team-Meta-Shape
- **Wahl:** `{ provider_config_id, api_key, draft_* }`; Runtime: Config → `type` + `base_url`.
- **Warum:** Ein Key-Feld weniger Verwechslung; Typ kommt immer aus dem Eintrag.
- **Alternative:** Typ weiter am Team speichern — Drift-Risiko wenn Admin den Eintrag ändert.

### 3. Löschregel
- **Wahl:** Löschen blockieren, solange Teams den Eintrag referenzieren; Admin sieht die Zahl der Teams.
- **Warum:** Keine stillen Broken Connections.
- **Alternative:** Cascade auf „unverbunden“ — überraschend für Admins.

### 4. Migration
- **Wahl:** Einmalig: aus aktueller `wiki.base_url` und allen genutzten Team-Typen Einträge erzeugen (Label z. B. „Outline“ / „Outline (2)“ wenn nötig); Teams auf passende ID mappen; `wiki.base_url` danach nicht mehr als Runtime-Quelle lesen (Option kann leer bleiben oder nur noch für Rollback-Hinweis).
- **Warum:** Zero-Touch für bestehende Outline-Setups.
- **Alternative:** Manuelle Neu-Konfiguration — unnötig hart.

### 5. Same-Origin / Sidebar
- **Wahl:** Pro Team-Verbindung die Config-Base-URL; Multi-Team-Sidebar kann mehrere Origins haben — Share-Merker und Link-Sanitize gegen die URL der jeweiligen Verbindung.
- **Warum:** Spec verlangt Origin des Provider-Eintrags.
- **Alternative:** Union aller Config-Origins global — zu weit für Fremd-Shares.

### 6. Beziehung zu p2-5
- Spec-Delta „Base-URL bleibt instanzweit“ aus `p2-5` wird durch diesen Change ersetzt; bei Archive-Reihenfolge zuerst `p2-5`, dann `p2-6`, oder gemeinsam syncen.

## Risks / Trade-offs

- [Vergessene `baseUrl()`-Aufrufer] → Grep + zentrale `ProviderConfig::baseUrl($id)` / Connection-DTO mit `base_url`.
- [Migration bei leerer base_url] → Keine Einträge; Teams bleiben unvollständig bis Admin anlegt.
- [Eintrag-Typ geändert bei gebundenen Teams] → Erlaubt; nächster Call nutzt neuen Typ/URL — in UI warnen.

## Migration Plan

1. Deploy Modul mit Migration/Boot-Hook.
2. Hook legt Configs an und schreibt Team-Meta um.
3. Admin prüft Wiki-Einstellungen → Provider-Liste.
4. Rollback: alte Modul-Version erwartet wieder `provider` + globale URL — Migrations-Reverse oder Backup der Options/Meta vor Upgrade.

## Open Questions

Keine spekrelevanten. UI-Detail (Inline-Tabelle vs. Unterseite) in Tasks als schlanke Liste auf der bestehenden Settings-View.
