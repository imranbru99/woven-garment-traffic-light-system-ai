<div align="center">

<img src="docs/screenshots/hero-banner.jpg" alt="Woven TLS — AI-Powered Traffic Light System for Woven Garments" width="100%" />

# 🚦 Woven TLS — AI-Powered Traffic Light System for Woven Garments

**Stop defects at the sewing needle — not at the packing carton.**  
A complete, production-ready **Industry 4.0 Quality Control, Live Floor Monitoring & AI Advisory Platform** engineered specifically for woven garment factories (**shirts, trousers, jackets, denim**).

[![Laravel 13](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![Filament 5](https://img.shields.io/badge/Filament-5.x-F59E0B?style=for-the-badge&logo=filament&logoColor=white)](https://filamentphp.com)
[![Livewire 4](https://img.shields.io/badge/Livewire-4.x-FB70A9?style=for-the-badge&logo=livewire&logoColor=white)](https://livewire.laravel.com)
[![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![Tailwind CSS 4](https://img.shields.io/badge/Tailwind_CSS-4.x-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white)](https://tailwindcss.com)
[![Pest 4](https://img.shields.io/badge/Tested_with-Pest_4-10B981?style=for-the-badge)](https://pestphp.com)
[![Languages](https://img.shields.io/badge/Languages-English_%26_বাংলা-059669?style=for-the-badge)](#bilingual-english--bangla-support)
[![Scale](https://img.shields.io/badge/Scale-3%2C000%2B_Workstations-0F172A?style=for-the-badge)](#enterprise-scalability--engineering)

[Live Screenshots](#-application-showcase) • [ROI & Time Savings](#-massive-business-impact--time-savings) • [All Features](#-complete-feature-suite) • [How TLS Works](#-the-traffic-light-rule-engine-100-deterministic) • [AI Capabilities](#-advisory-ai-privacy-first--budget-controlled) • [Hardware Lights](#-optional-esp32-workstation-light-units) • [Quick Start](#-quick-start-5-minutes)

</div>

---

## 🎯 Why Woven Garment Factories Need Woven TLS

In traditional woven RMG factories (shirts, trousers, jackets, denim), defects are often caught **hours too late**—on clipboards, in end-of-day Excel sheets, or worse, at End-line / Final AQL inspection after hundreds of defective garments have already been sewn. Reworking woven seams (collars, plackets, waistbands, zipper flies, flat-felled denim seams) costs **5×–10× more** than preventing the defect at the workstation and risks **air-freight penalties, buyer chargebacks, and cancelled orders**.

**Woven TLS** replaces paper traffic-light cards and manual MIS spreadsheets with a **sub-20-second offline Tablet PWA**, **real-time Reverb TV Line Boards**, **automated Red-flag escalations & CAPA tracking**, **optional ESP32 tower lights**, and an **advisory AI engine**—deployable on a **self-managed VPS or an on-premise Factory LAN server** with zero per-seat SaaS lock-in.

---

## 💰 Massive Business Impact & Time Savings

What happens when a 20-line woven factory (600+ operators) switches from paper TLS cards & Excel to **Woven TLS**?

| Daily Factory Bottleneck | Traditional Paper & Excel Process | With Woven TLS | Direct Time & Cost Saved |
| :--- | :--- | :--- | :--- |
| **Inline QC Audit per Workstation** | 90–120 sec (find card, write tally, flip physical flag, walk to tell supervisor) | **Under 20 seconds** (QR scan → tap `0/1/2` → tap defect → instant Green/Yellow/Red) | **~75% faster audits** — 1 QC covers **2× more rounds/day** |
| **Red Flag Response & Containment** | 25–60 min delay before supervisor notices; 50–150 bad garments sewn | **Instant (<2 sec)** in-app, Email, SMS, TV Board & ESP32 buzzer + automatic **Bundle Hold** | **60–80% less bulk rework** & seam-ripping damage |
| **Daily Quality MIS & Pareto Reports** | 3–4 hours/day manually typing paper sheets into Excel & building charts | **0 minutes (Real-time)** — pre-aggregated summaries + 1-click **PDF & Excel (.xlsx)** | **Saves 80–100 MIS staff hours/month** |
| **Buyer Audit Preparation (H&M, Zara, M&S, Levi's)** | 1–2 full days digging through paper binders for CAPA & DHU history | **10 seconds** — 1-click **Buyer Audit PDF Pack** with immutable audit trail | **99% faster audit readiness** & higher buyer compliance score |
| **Machine Breakdown Downtime** | Verbal complaints, untracked mechanic response & repeat skip-stitch failures | **Auto-raised Maintenance Ticket** from Red CAPA tracking **Response & Repair time (MTTR)** | **25–40% faster machine turnaround** & higher line efficiency |
| **Risk Detection & Retraining** | Discovered only after operator ruins an entire PO | **Proactive AI Red-Risk Score** with clear reasons + automatic **Retraining Flag** | **Lower DHU (15–35% reduction)** & higher **RFT%** |
| **Factory Wi-Fi Outages** | System stalls; inspectors go back to paper | **100% Offline-First PWA** with IndexedDB queue & UUID deduplicated auto-sync | **Zero inspection downtime** & zero duplicate records |

> ### 📈 Bottom-Line Opportunity for a 10–30 Line Woven Factory
> - **Save 120–250+ man-hours every month** across QC inspectors, supervisors, and MIS clerks.
> - **Boost Right First Time (RFT%) by 5–12%** and cut alteration/rework labour costs dramatically.
> - **Win & retain Tier-1 global buyers** by proving immutable, timestamped inline quality governance and CAPA verification on demand.
> - **Zero recurring SaaS fees:** Self-host on a single Ubuntu VPS or local Factory LAN server—even scale up to **3,000+ workstations across multiple factories** from one deployment.

---

## 📸 Application Showcase

### 1. Executive Admin Dashboard & Live Pareto Analytics (`/admin`)
Instant factory-wide visibility into Green / Yellow / Red workstation distribution, Open Escalated Alerts, Today's Average DHU, Line Efficiency %, and a live **Top Defects Pareto Chart**—all powered by Filament 5 and pre-aggregated summary tables.

<img src="docs/screenshots/admin-dashboard.png" alt="Woven TLS Admin Dashboard with KPI Cards and Top Defects Pareto Chart" width="100%" />

---

### 2. Full-Screen Floor TV Live Line Board (`/tv/board`)
Mount big TV screens above every sewing line. Each workstation renders in exact sewing-line grid layout with real-time **Laravel Reverb WebSocket** updates, pulsing Red alerts, overdue re-check indicators, buyer/style/target metadata, and live Green / Yellow / Red counters.

<img src="docs/screenshots/tv-live-board.png" alt="Full-Screen Floor TV Live Line Board showing 30 Workstations" width="100%" />

---

### 3. Sub-20-Second Offline Inline QC Tablet PWA (`/pwa/inline`)
Purpose-built for factory tablets and smartphones: scan Operator or Machine QR codes via camera (or tap the line grid), enter checked/defective pieces with giant glove-friendly buttons, tap bilingual (English / বাংলা) colour-coded defect pads, attach compressed defect photos, see the **Green / Yellow / Red** colour immediately, and **work seamlessly offline** with zero-duplicate UUID sync.

<div align="center">
<img src="docs/screenshots/inline-qc-pwa.png" alt="Offline-First Inline QC Tablet PWA with Live Red Preview and Defect Pad" width="85%" />
</div>

---

### 4. Quality Reports, Pareto Analysis & 1-Click Exports (`/admin/reports`)
Filter any date range to compare Line Performance, DHU, RFT%, Target vs. Actual, Efficiency %, Downtime, and Pareto defect share—then export **PDF Summaries**, low-memory **Excel (`.xlsx`)** spreadsheets, **Operator QR ID Cards**, or **Buyer Quality Audit Packs** in one click.

<img src="docs/screenshots/reports-pareto.png" alt="Quality Reports, Pareto Bars, PDF, Excel and Buyer Audit Exports" width="100%" />

---

### 5. Privacy-First AI Quality Advisor (`/admin/ai-advisor`)
Managers ask plain-language questions in **English or বাংলা** answered strictly via **predefined safe factory query tools** (zero raw AI-written SQL), review transparent **Red-Risk Scores** for operators & operations with human-readable reasons, and monitor live monthly AI spend against hard budget caps—while all operator names are stripped before any external API call.

<img src="docs/screenshots/ai-advisor.png" alt="AI Quality Advisor with Safe Query Tools and Red-Risk Assessments" width="100%" />

---

## ⚙️ The Traffic Light Rule Engine (100% Deterministic)

Every colour decision is computed by a thoroughly unit-tested deterministic rule engine (`TrafficLightRuleEngine`). **AI can never decide or override a Traffic Light colour**, and **Red can never be cleared by manual edit.**

```mermaid
flowchart LR
    A["Inline QC Audits Sample<br/>(Default: 7 Pieces)"] --> B{"Defective Pieces /<br/>Critical Defect?"}
    B -->|"0 Defective"| G["🟢 GREEN<br/>Recheck in 120 min"]
    B -->|"1 Non-Critical"| Y["🟡 YELLOW<br/>Early Warning · Recheck in 45 min"]
    B -->|"≥ 2 Defective OR<br/>Any 1 Critical Defect"| R["🔴 RED FLAG<br/>Alert Supervisor & Line Chief<br/>Hold Bundles · Trigger ESP32 Buzzer"]
    R --> C["Log Root Cause & CAPA<br/>(+ Auto Maintenance Ticket if Machine Fault)"]
    C --> D["Full-Sample Re-Inspection<br/>(7 pcs, 0 defects)"]
    D -->|"Passed"| G
    D -->|"Failed / No CAPA"| R
    R -->|"Repeated Red in 24h"| E["🚨 Escalate to Quality & Production Managers<br/>Flag Operator Retraining & Machine Check"]
```

- **Editable Rule Hierarchy:** Configure custom sample sizes, thresholds, re-check intervals, and escalation timers at **Factory**, **Buyer** (e.g., stricter AQL 1.5 rules for Zara/Levi's), or **Style** level (`Style > Buyer > Factory > Default`).
- **Immutable Ledger + Audit Trail:** Inspection rows cannot be edited or deleted at the model or policy level. Administrative notes are appended to an immutable `inspection_audit_logs` table.

---

## 🧩 Complete Feature Suite

| Module | Capabilities & Opportunities |
| :--- | :--- |
| **1. Master Data & QR Badges** | Multi-factory hierarchy (Factory → Unit → Floor → Line → Workstation), Machines, Operators with auto-generated QR tokens & printable **PDF QR ID cards**, Buyers, Styles (Shirt, Trouser, Jacket, Denim + SMV), Orders (Color/Size/Qty matrices), Operation Bulletins (EN + বাংলা), and Minor/Major/Critical Defect Catalog. |
| **2. Inline Inspection PWA** | Installable tablet PWA (`/pwa/inline`), live camera QR scanner (`html5-qrcode`) + hardware wedge support, `<20s` large-button tap flow, client-side JPEG photo compression, IndexedDB offline storage, and UUID-deduplicated batch sync (`/api/v1/inline-inspections/sync`). |
| **3. End-line Inspection** | Pass / Alter / Reject logging per order, color, and size with automatic **DHU (Defects per Hundred Units)**, **RFT% (Right First Time)**, and **Defect Rate %** calculation. |
| **4. Alerts, Escalations & CAPA** | Instant In-App (Filament), Email, and pluggable **SMS** (Log, Generic HTTP for SSL Wireless / BulkSMSBD / ElitBuzz, Twilio). Automatic L1/L2 escalation timers, Bundle Hold tracking, and CAPA verification gated before Red release. |
| **5. Live Line Board & TV Mode** | Real-time Reverb WebSocket workstation layout board (`/tv/board` + Filament `/admin/live-line-board`) with resilient auto-reconnect and 15s LAN fallback polling. |
| **6. Production Tracking** | Hourly Target vs. Actual output, earned SMV, automated **Line Efficiency %**, and **Line Stoppage** logging with categorized reasons & downtime calculation. |
| **7. Maintenance Tickets** | One-click ticket creation directly from a machine-fault Red CAPA; tracks mechanic **Response Time** & **Repair Time (MTTR)** and automatically updates machine status (`active` / `under_maintenance`). |
| **8. Reports & Buyer Audits** | Operator, Line, Floor, Style, and Buyer performance rollups, Top Defects **Pareto Chart**, **PDF** (DomPDF), low-memory **Excel `.xlsx`** (OpenSpout), and **Buyer Quality Audit Packs**. |
| **9. Settings & Localization** | Per-factory rules, shifts, holidays, notification channels, AI budget limits, `Asia/Dhaka` default timezone, and instant **English / বাংলা** language switching. |

---

## 🤖 Advisory AI (Privacy-First & Budget-Controlled)

Built behind a clean `AiProvider` interface with **OpenAI** (`gpt-4o-mini`) and **Google Gemini** (`gemini-2.5-flash`) drivers running asynchronously on **Laravel Horizon queues**:

- **Plain-Language Daily Line Briefings (EN & বাংলা):** Automated end-of-shift quality summaries highlighting Red spikes, DHU, top defects, and actionable floor checks.
- **Red-Risk Scoring with Reasons:** Identifies operators and critical operations most likely to turn Red, with transparent reasons (no black-box guesses).
- **CAPA Root-Cause Suggestions:** Learns from your factory's own past verified CAPAs to suggest proven corrective actions.
- **Manager Natural-Language Q&A:** Managers ask questions in English or Bangla; the system executes **only predefined safe Eloquent query tools**—**zero AI-written raw SQL**.
- **Optional Photo Defect Hint (OFF by default):** Can suggest a defect code from an uploaded photo, always requiring human QC confirmation.
- **Strict Safeguards:**
  - `AiDataAnonymizer` strips all operator names, phone numbers, and emails before data leaves the server.
  - `AiBudgetGuard` logs every AI call's tokens, latency, and USD cost and enforces a hard monthly budget limit per factory.
  - Returns **"Not enough data"** / **"পর্যাপ্ত ডেটা নেই"** when inspection history is below minimum threshold instead of hallucinating.
  - **100% resilient offline/without AI:** If AI is disabled, unconfigured, or over budget, the entire Traffic Light System works without interruption.
- **Future-Ready Camera Vision API:** Real-time camera defect detection is out of scope for v1, and a validated webhook endpoint (`POST /api/v1/vision/events`) + `vision_inference_events` table is ready for future edge-AI camera integration.

---

## 💡 Optional ESP32 Workstation Light Units

Bring physical visual management right to every sewing machine:
- **Token-Secured Hardware API:** `POST /api/v1/hardware/heartbeat` and `GET /api/v1/hardware/state` (rate-limited, SHA-256 hashed bearer tokens).
- **Dual Transport:** Default **HTTP** (works cleanly behind factory LAN NAT) + optional **MQTT** driver (`php-mqtt/client`).
- **Device Registry & Offline Alerts:** Manage units in **Admin → Settings & Hardware → Hardware Devices**. Automatic offline detection raises an alert if a device stops sending heartbeats.
- **Included Sample Firmware:** Ready-to-flash Arduino/ESP32 sketch in [`firmware/esp32-tls-light/esp32_tls_light.ino`](firmware/esp32-tls-light/esp32_tls_light.ino) controlling Green/Yellow/Red LED relays, blinking Red mode, and an audible Red buzzer (silenced automatically upon Supervisor acknowledgment).

---

## 🔐 Role-Based Access Control (10 RMG Roles)

Every query and route is strictly scoped by **Factory**, **Floor**, and **Line** with automated cross-factory isolation tests:

| Role | Primary Workspace | Key Permissions |
| :--- | :--- | :--- |
| **Super Admin** | `/admin` | Multi-factory setup, global governance |
| **Factory Admin** | `/admin` | Full factory master data, users, rules, settings, hardware |
| **Quality Manager** | `/admin` | TLS rules, alerts, CAPA verification, reports, exports, AI advisor |
| **Production Manager** | `/admin` | Hourly production, stoppages, efficiency reports, AI advisor |
| **Line Chief** | `/admin` + `/tv/board` | Assigned floor/lines alerts, CAPA, production, maintenance requests |
| **Supervisor** | `/admin` + `/tv/board` | Assigned line Red response, CAPA entry, hourly output |
| **Inline QC** | `/pwa/inline` | Fast QR inline audits, re-inspections, defect photos, offline sync |
| **End-line QC** | `/admin` | Pass / Alter / Reject recording & defect tagging |
| **Maintenance** | `/admin` | Maintenance tickets, response/repair tracking, hardware lights |
| **Viewer (TV Display)** | `/tv/board` | Read-only live line boards & KPI dashboards |

---

## 🚀 Enterprise Scalability & Engineering

- **Designed for 3,000+ Workstations:** Denormalized live tile state on `workstations` (`O(line)` live-board reads), composite `(factory_id, ...)` indexes on all hot tables, and pre-aggregated `hourly_line_summaries`, `daily_line_summaries`, and `daily_operator_summaries` tables.
- **Clean Architecture:** Service & Action classes, thin controllers, PHP 8.3+ typed Enums, readonly DTOs, UUID primary keys for offline-created records, API/hardware rate limiting, private validated photo storage, automated `spatie/laravel-backup` schedules, and `Asia/Dhaka` default timezone.
- **Bilingual English & বাংলা Support:** Instant toggle across Admin Panel, PWA, defect names, operation bulletins, alerts, AI briefings, and complete user manuals ([English](docs/user-manual-en.md) & [বাংলা](docs/user-manual-bn.md)).

---

## ⚡ Quick Start (5 Minutes)

### Prerequisites
- PHP `8.3+` (tested on `8.4`), Composer `2.x`, Node.js `20+`
- MySQL `8.0+` & Redis `7+` for production (SQLite works out of the box for instant local evaluation)

### Local Installation & Realistic Demo Factory
```bash
git clone <your-repo-url> woven-tls
cd woven-tls

cp .env.example .env
# For instant local SQLite preview, set DB_CONNECTION=sqlite, QUEUE_CONNECTION=sync, CACHE_STORE=database, SESSION_DRIVER=database

composer install
npm install && npm run build

php artisan key:generate
php artisan migrate:fresh --seed
```

> `DemoFactorySeeder` populates **Dhaka Woven Apparels Ltd.** with **4 woven lines** (Formal Shirts, Chino Trousers, 5-Pocket Denim, Utility Jackets), **120 operators & machines (30/line)**, **buyers (H&M, Zara, M&S, Levi's)**, **ESP32 devices**, and **30 days of realistic inspection, end-line, production, CAPA, and maintenance history**.

### Launch Locally
```bash
php artisan serve
```

| Interface | URL | Demo Email | Password |
| :--- | :--- | :--- | :--- |
| **Admin & Reports Panel** | `http://127.0.0.1:8000/admin` | `admin@woventls.local` | `password` |
| **Quality Manager / AI** | `http://127.0.0.1:8000/admin/ai-advisor` | `qm@woventls.local` | `password` |
| **Inline QC Tablet PWA** | `http://127.0.0.1:8000/pwa/inline` | `inlineqc@woventls.local` | `password` |
| **Full-Screen TV Board** | `http://127.0.0.1:8000/tv/board` | `tv@woventls.local` | `password` |
| **Maintenance Mechanic** | `http://127.0.0.1:8000/admin` | `maintenance@woventls.local` | `password` |

*(Additional seeded roles: `superadmin@`, `pm@`, `chief@`, `supervisor@`, `endlineqc@` — all at `@woventls.local` with password `password`.)*

---

## 🔌 REST & Hardware API Highlights

| Method | Endpoint | Auth | Purpose |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/v1/pwa/bootstrap` | Session / Sanctum | Cache rules, lines, workstations, QR tokens & defects for offline PWA |
| `GET` | `/api/v1/pwa/resolve-qr?code=...` | Session / Sanctum | Resolve operator or machine QR badge |
| `POST` | `/api/v1/inline-inspections` | Session / Sanctum | Record inline audit via deterministic rule engine |
| `POST` | `/api/v1/inline-inspections/sync` | Session / Sanctum | Idempotent UUID batch sync (up to 200 offline inspections) |
| `POST` | `/api/v1/inline-inspections/{id}/photos` | Session / Sanctum | Upload validated defect photo (private disk) |
| `GET` | `/api/v1/live-board?line_id=...` | Session / Sanctum | Real-time line layout snapshot & active alerts |
| `POST` | `/api/v1/vision/events` | Session / Sanctum | Reserved future camera-vision ingestion endpoint |
| `POST` | `/api/v1/hardware/heartbeat` | Hardware Bearer Token | ESP32 heartbeat & live color/buzzer/blink command |
| `GET` | `/api/v1/hardware/state` | Hardware Bearer Token | Poll current workstation light state |

---

## 🧪 Running Automated Tests (Pest)

```bash
./vendor/bin/pest
```

Covers factory isolation, immutable records, rule engine edge cases, rule hierarchy resolution, offline UUID deduplication, Red → CAPA → Re-inspection release gate, L1/L2 escalations, maintenance MTTR, DHU/RFT/efficiency calculations, PDF/Excel/QR exports, AI anonymization/budget guard/safe query tools, and ESP32 hardware API.

---

## 📚 Documentation & Production Deployment

- **Production VPS & Factory LAN Guide (Nginx, PHP-FPM, MySQL 8, Redis, Horizon, Reverb, Supervisor, Cron Backups):** [`docs/deployment-guide.md`](docs/deployment-guide.md)
- **User Manual (English):** [`docs/user-manual-en.md`](docs/user-manual-en.md)
- **ব্যবহারকারী নির্দেশিকা (বাংলা):** [`docs/user-manual-bn.md`](docs/user-manual-bn.md)
- **ESP32 Traffic Light Firmware & Wiring:** [`firmware/esp32-tls-light/README.md`](firmware/esp32-tls-light/README.md)

---

## 🌍 Commercial & Extension Opportunities

Whether you are a **woven garment manufacturer**, an **RMG group running multiple plants**, or an **industrial software integrator**, Woven TLS opens immediate opportunities:
- **Multi-Factory SaaS or Group ERP Module:** Built-in `factory_id` tenant isolation lets you onboard 1 to 100+ garment units on one cluster.
- **Buyer Portal Integration:** Share live AQL/DHU compliance packs directly with global buying houses.
- **Smart Factory IoT Rollout:** Equip sewing stations with ~$8 ESP32 tower lights using the included firmware and HTTP/MQTT API.
- **Edge-AI Vision Ready:** Plug future overhead sewing-needle camera models straight into `/api/v1/vision/events` without re-architecting core quality governance.

---

## 🤝 Let's Connect & Collaborate

I am open to **Senior Remote Full-Stack Roles**, **AI Platform Architecture Contracts**, and **Enterprise Technical Advisory**.

- **Timezone:** `UTC+6 (Dhaka / Rangpur, Bangladesh)` — Flexible overlap with US, UK, and European business hours.
- **Delivery Mode:** Async-ready, Slack, Discord, Jira, GitHub, and production-first accountability.

| Channel | Address / Handle | Quick Action |
| :--- | :--- | :--- |
| 🌐 **Primary Portfolio** | `imrandev.bd` | [Visit Site ↗](https://imrandev.bd) |
| 📦 **Packagist Packages** | `packagist.org/packages/imrandevbd/` | [View Packages ↗](https://packagist.org/packages/imrandevbd/) |
| 💼 **LinkedIn Profile** | `linkedin.com/in/imranbru99` | [Connect ↗](https://linkedin.com/in/imranbru99) |
| 🐙 **GitHub Profile** | `github.com/imranbru99` | [Follow ↗](https://github.com/imranbru99) |
| 💬 **WhatsApp Direct** | `+880 1576-918420` | [Chat Now ↗](https://wa.me/8801576918420) |
| 📧 **Direct Email** | `me@imrandev.bd` | [Send Email ↗](mailto:me@imrandev.bd) |
| 🐦 **X (Twitter)** | `@imrandev_bd` | [Follow ↗](https://x.com/imrandev_bd) |
| 📺 **YouTube Tech** | `@ImranDevBD` | [Subscribe ↗](https://youtube.com/@ImranDevBD) |

---

<div align="center">
  <strong>Built with Laravel 13 · Filament 5 · Livewire 4 · Reverb · Horizon · Pest 4</strong><br/>
  <em>Engineered for Woven Garment Quality Excellence</em>
</div>
