# Woven TLS — User Manual (English)

## 1. How the Traffic Light System Works
An Inline QC inspector audits a random sample (default **7 pieces**) at each sewing workstation:
- **Green (0 defective pieces):** Quality is on target. Next routine check in 2 hours.
- **Yellow (1 non-critical defective piece):** Early warning. Operator alerted; shorter re-check in 45 minutes.
- **Red (2+ defective pieces OR any 1 Critical defect):** Stop & contain!
  1. Supervisor & Line Chief are alerted immediately (in-app, email, SMS, and workstation ESP32 light/buzzer).
  2. Affected garment bundles are placed on **Hold**.
  3. Supervisor/Line Chief records **Root Cause & Corrective Action (CAPA)** (and opens a Maintenance Ticket if caused by a machine).
  4. Inline QC performs a fresh **Re-inspection** (full sample size, 0 defects). **Red returns to Green only after a passed re-inspection — never by manual edit.**
  5. **Repeated Red** automatically escalates to Production & Quality Managers and flags operator retraining or machine check.

> **Important:** AI features are strictly advisory and never decide or override Traffic Light colours.

---

## 2. Inline QC Tablet PWA (`/pwa/inline`)
Designed to complete an audit in **under 20 seconds**:
1. Tap **Scan Operator / Machine QR** (or tap the workstation tile in your line).
2. Confirm **Checked Pieces** (defaults to 7).
3. Tap **Defective Pieces** (`0`, `1`, `2`, `3`, or `+`).
4. If defects exist, tap the colour-coded **Defect Code** buttons and optionally attach a photo.
5. Check the instant **Green / Yellow / Red** preview and tap **Save Inspection**.
6. **Offline Support:** If factory Wi-Fi drops, inspections save safely on the tablet and automatically sync without duplicates once online.

---

## 3. Supervisors, Line Chiefs & Maintenance
- Open **Admin Panel (`/admin`) -> Quality Control -> Alerts**.
- Click **Acknowledge** to confirm response (this also silences the workstation hardware buzzer).
- Click **Log Root Cause / CAPA** to record the root cause, corrective action, and optionally auto-raise a **Maintenance Ticket** for machine faults.
- Maintenance technicians track response and repair times under **Production & Maintenance -> Maintenance Tickets** (`Start Repair` -> `Resolve`).

---

## 4. Live Line Board & TV Display (`/tv/board`)
- Open `/tv/board` on floor TV screens (using a `Viewer` account) and click **Fullscreen**.
- Tiles update in real time via Laravel Reverb WebSockets and show Green/Yellow/Red counters plus active Red alerts.

---

## 5. Reports, Exports & AI Quality Advisor
- Go to **Reports & AI -> Quality Reports & Exports** to view Line Performance, DHU, RFT%, Efficiency, and Top Defects Pareto, and download **PDF**, **Excel (.xlsx)**, or **Buyer Audit Packs**.
- Go to **Reports & AI -> AI Quality Advisor** to read daily EN/BN summaries, check Red-risk scores, or ask plain-language questions (answered using safe factory query tools only).
