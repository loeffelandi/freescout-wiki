# Design

## Context

Siehe [proposal.md](proposal.md) — Why. Heute speichert `TeamConnection` Meta `wiki` am Team-User (`provider_config_id`, verschlüsselter Key, Draft). `TeamAccess::connectionsForUser` und `InboundSearch::teamsForMailbox` kennen nur Teams. Postfächer haben dieselbe `getMeta`/`setMeta`-API. `wiki_search_cache` indexiert nur `team_id`; Postfach-IDs würden kollidieren. `module.json` verlangt noch `requiredModules.teams`.

## Goals / Non-Goals

**Goals:**

- Meta-Speicher für Postfächer wiederverwendet die Team-Validierung.
- Ticket-Kontext: Team-Verbindungen plus höchstens eine Postfach-Verbindung des Ticket-Postfachs.
- Dedup über `provider_config_id` + Dokument-ID; Postfach-Treffer gewinnt; Lesen/Share/Ask in derselben Reihenfolge.
- Such-Cache trennt Team- und Postfach-Zeilen über `mailbox_id`.
- Settings: Postfach-Liste immer; Team-Block nur bei aktivem Teams-Modul.
- `requiredModules.teams` entfernen.

**Non-Goals:**

- Mehrere Wiki-Verbindungen pro Postfach.
- Postfach-Schlüssel agentenweit (Union über alle Postfächer des Agenten).
- Entfernen der Team-Anhänge.
- Neue Provider-Typen oder KI-Änderungen.

## Decisions

### 1. Meta-Speicher
- **Wahl:** `MailboxConnection` lädt `\App\Mailbox` und delegiert an `TeamConnection::get/save/clear` (gleiche Meta-Form unter `wiki`). Keine zweite Validierung.
- **Warum:** Postfach und Team teilen dieselbe Form; Drift vermeiden.
- **Alternative:** Eigenes Meta-Schema am Postfach — doppelte Fehlerpfade.

### 2. Ticket-Verbindungen
- **Wahl:** `connectionsForTicket($user, $conversation)` = Team-Verbindungen des Agenten + optional Postfach-Verbindung (`team_id = 0`, `mailbox_id` gesetzt, Anzeigename = Postfachname), wenn Agent das Postfach sehen darf.
- **Warum:** Spec verlangt Vereinigung ohne Unterdrückung; Postfach nur am Ticket-Postfach.
- **Alternative:** Union aller Postfächer des Agenten — widerspricht der Ticket-Sichtbarkeit.

### 3. Dedup und Schlüsselreihenfolge
- **Wahl:** Dedup-Schlüssel `provider_config_id` + Dokument-ID. Bei Kollision behält der Postfach-Treffer. Lesen/Share/Ask: Postfach-Verbindungen zuerst, dann Teams. Ein Fehler bricht die übrigen nicht ab.
- **Warum:** Ticket-lokaler Schlüssel ist die engere Bindung; zwei Outline-Hosts bleiben getrennt.
- **Alternative:** Dedup nur über Provider-Typ — kollidiert bei mehreren Einträgen desselben Typs.

### 4. Such-Cache
- **Wahl:** Migration: Spalte `mailbox_id` default `0`; Unique `(conversation_id, team_id, mailbox_id, thread_id)`. Team-Zeilen: `mailbox_id = 0`. Postfach-Zeilen: `team_id = 0`, `mailbox_id` gesetzt.
- **Warum:** Team- und Postfach-IDs überlappen numerisch.
- **Alternative:** Negative IDs oder Prefix in `team_id` — fragil und undurchsichtig.

### 5. Teams-Modul-Gate
- **Wahl:** Flag `wiki.teams_available` aus `\Module::isActive('teams')` und `class_exists('\Team')`. View blendet Team-Block aus; Team-AJAX antwortet ohne Modul mit Fehler/leer; Runtime liefert keine Teams.
- **Warum:** Spec verlangt keine leere Team-Zeile und keine harte Abhängigkeit.
- **Alternative:** Soft-Require in `module.json` — FreeScout zeigt dann Warnungen, die UI bliebe verwirrend.

### 6. Settings-UI
- **Wahl:** Zweite Liste und zweites Modal auf der Provider-Karte (gleiche Felder wie Team, ohne `on*`-Attribute). `ProviderConfigs::mailboxesForConfig` / `attachableMailboxes`; `delete` zählt Team- und Postfach-Referenzen.
- **Warum:** Spiegelt die bestehende Team-UX; ein Eintrag, zwei Anhangstypen.
- **Alternative:** Eigene Settings-Unterseite — mehr Navigation ohne Nutzen.

## Risks / Trade-offs

- [Doppelte Suche gegen denselben Host] → Akzeptiert; Dedup hält die UI schlank; Fehler pro Anhang sichtbar.
- [Vergessene `connectionsForUser`-Aufrufer im Ticket-Pfad] → Grep aller Ticket-Controller/Support; Tests für Dual-Zugang.
- [Alte Cache-Zeilen ohne `mailbox_id`] → Migration default `0`; Unique-Index erst nach Spalte.
- [Teams-Modul später aktiviert] → Bestehende Team-Meta bleiben; UI erscheint, sobald das Modul aktiv ist.

## Migration Plan

1. Deploy mit Migration `mailbox_id` und Code.
2. `requiredModules.teams` entfernt; Admin hängt Postfächer in Wiki-Einstellungen.
3. Bestehende Team-Anhänge unverändert.
4. Rollback: alte Modul-Version ignoriert `mailbox_id` und Postfach-Meta; Meta am Postfach bleibt harmlos liegen.

## Open Questions

Keine spekrelevanten.
