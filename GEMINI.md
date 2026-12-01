# Project Rules: PetroFleet (URCA Solutions)

## 1. UI & Visual Design Philosophy (منهج البساطة في تصميم الصفحات)

### Simplicity & Single-Purpose Pages
- **Minimalism First**: Every page must stay focused on its core purpose. Avoid visual clutter, redundant navigation links, unrequested widgets, or walls of explanatory text.
- **Landing / Entry Pages (`/`)**: Keep introductory screens ultra-concise with only essential elements:
  - Full-width interactive brand wordmark (`PETROFLEET`) with **per-letter hover zoom only** (hovering one letter enlarges and highlights only that letter without shifting or scaling neighboring letters).
  - Up to 3 concise, scannable summary cards with subtle sequential CSS animations.
  - A single primary Call-to-Action button (`تسجيل الدخول` -> `/login`), without extra header/footer noise.
- **Dedicated Flows**: Keep Login (`/login`) and Operational Dashboard/POS (`/dashboard`) cleanly separated from the introductory landing page.
- **Smooth Purposeful Animations**: Use lightweight CSS keyframe animations (`fadeSlideUp`, sequential highlight pulses, subtle hover lift) that guide attention without distracting from operational tasks.

### Strict Color Palette & Typography
- **Primary Surface (White)**: `#FFFFFF` (`bg-white`) for cards, modals, tables, inputs, and POS screens, with subtle `#F9FAFB` (`bg-neutral-50`) page canvas where card separation is needed. Never use dark-mode backgrounds on pages or components.
- **Secondary Color (Charcoal Black / أسمر)**: `#111827` (`bg-neutral-900`, `text-neutral-900`) for primary typography, table headers, high-contrast context bars, POS hardware bezels, and secondary buttons.
- **Minimal Cobalt Blue (`#0047AB`)**: Use sparingly for primary CTA buttons, active tabs/role pills, and key financial KPIs.
- **Complementary Accent (`#D97706` / `amber-50..800`)**: Warm Amber-Gold (the complement of Cobalt Blue) used sparingly for security/geofence alerts, lock badges, and subtle icon accents.
- **Font Family**: `Arial, 'Segoe UI', Tahoma, sans-serif` (and monospace `Consolas, monospace` for transaction codes, NFC UIDs, GPS coordinates, and receipt slips).

---

## 2. Project Structure & Architecture Rules
- **Single Unified Laravel Root**: All backend APIs, Blade views, public assets, SQL schemas, presentations, docs, and tests live directly under `d:\projects\station\` (never split into separate `server/` or `laravel/` subdirectories).
- **Domain Defaults**:
  - **Currency**: Egyptian Pound (`ج.م` / EGP).
  - **Company / Author**: `URCA - م. عبدالهادي العدوي`.
  - **Client / Station**: `أستاذ علي - محطة بترومين أجا`.
- **Security & Financial Integrity**:
  - Hierarchical RBAC (`super_admin`, `company_admin`, `attendant`) with strict tenant isolation (`ScopeTenantCompany`).
  - Always protect fueling deductions with database row locks (`lockForUpdate()`), `idempotency_key` deduplication, Driver PIN lockout (3 failed attempts -> 15-minute lock), Haversine GPS geofence checks, and cryptographic NFC verification.
