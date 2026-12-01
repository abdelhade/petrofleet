# PetroFleet — Agent Execution Plan (4 Phases)
**الهدف:** تنفيذ منصة إدارة تموين أساطيل PetroFleet تدريجيًا، مع تسليم واختبار كل مرحلة قبل بدء التالية.  
**Stack مبدئي:** Laravel 12 / PHP 8.3+ / MySQL 8 / Sanctum / Spatie Permission / Blade + Blade + Bootstrap 5 RTL + Vanilla JavaScript + Vite.  
**قاعدة:** افحص المشروع الموجود أولًا ولا تعيد كتابته أو تستبدل معماريته دون مبرر وموافقة.

---

## تعليمات إلزامية للايجنت
1. اقرأ PRD والملفات الحالية، وافحص routes, migrations, models, views, dependencies, tests, configuration قبل أي تعديل.
2. لا تنفذ أكثر من مرحلة واحدة في كل مرة. لا تبدأ المرحلة التالية دون تقرير المرحلة الحالية وموافقة المستخدم.
3. استخدم Modular Monolith؛ افصل الـ business logic في Services/Actions، والتحقق في Form Requests، والصلاحيات في Policies، وAPI responses في Resources عند الحاجة.
4. الصلاحيات تُفرض في Backend، بما فيها scope الشركة والمحطة؛ إخفاء الأزرار وحده ليس حماية.
5. أي خصم/تعديل مالي يجب أن يكون ضمن DB transaction مع locking عند الحاجة. استخدم Idempotency لمنع تكرار العمليات.
6. لا تمسح معاملة مالية مؤكدة أو سجل audit. التصحيح يتم بقيود reversal/adjustment مرتبطة بالأصل وسبب واضح.
7. لا تخزن PIN أو tokens أو NFC secrets كنص مكشوف، ولا تسجلها في logs.
8. لا تستخدم بيانات mock على أنها بيانات حقيقية في production.
9. لا تدّع نجاح اختبار لم يتم تشغيله. اكتب الأمر والنتيجة الحقيقية، ووضّح ما لم يمكن اختباره.
10. حافظ على Arabic RTL، responsive layout، تصميم موحد Cobalt/Sky/White، خط عربي (Tajawal أو IBM Plex Sans Arabic)، Lucide icons، وحالات loading/empty/error.
11. عند نقص/تعارض المتطلبات، سجّل سؤالًا أو قرارًا مطلوبًا؛ لا تخترع قاعدة مالية أو تشغيلية جوهرية.
12. في نهاية المرحلة راجع diff، الملفات غير المقصودة، الأسرار، regressions، authorization، وأرفق تقريرًا.

## التقنيات المستهدفة (عدّل فقط بمبرر واضح)
- Backend: Laravel 12, PHP 8.3+, REST API عند الحاجة، Sanctum، Spatie Permission.
- Web: Blade, Blade 3, Vanilla JavaScript, Bootstrap 5 RTL CSS, Vite, Chart.js.
- DB: MySQL 8.
- Queue/cache: Redis عند توافره، Laravel Queue، Horizon اختياري.
- POS: ابدأ prototype بواجهة مناسبة للجهاز؛ NFC/Printer integration يتطلب تحديد موديل الجهاز وSDK واختبارًا فعليًا. Native Kotlin عند الحاجة لتكامل hardware عميق؛ لا تفترض Capacitor يدعم الجهاز قبل التحقق.
- Deployment: Ubuntu/Nginx, SSL, Supervisor, backups, logging, health checks.

---

# Phase 1 — Foundation & Central Administration
**الهدف:** بناء أساس النظام والهوية والصلاحيات والبيانات الرئيسية.

### Tasks
- [ ] فحص المشروع وتقرير baseline (version، بنية، routes، migrations، dependencies، tests، مشاكل).
- [ ] Layout موحد RTL: sidebar حسب الدور، topbar، breadcrumbs، reusable cards/tables/forms.
- [ ] Login/logout، تغيير/استعادة كلمة المرور حسب المتاح، session security.
- [ ] الأدوار: Super Admin، Station Admin، Company Admin/Owner، Worker.
- [ ] Permissions حسب module/action، Policies، scope station/company.
- [ ] إدارة المحطات: list/create/edit/details/status/location/contact/settings.
- [ ] إدارة الشركات: list/create/edit/details/status/contact/contracts/account type.
- [ ] إدارة المستخدمين وربطهم بالأدوار والنطاقات.
- [ ] أنواع الوقود والأسعار مع effective date/history.
- [ ] المركبات: company، plate، make/model، fuel type، status، بيانات أساسية.
- [ ] السائقون: بيانات أساسية، حالة، PIN lifecycle آمن (إن دخل نطاق المرحلة).
- [ ] Vehicle policies: fuel restrictions، limits، allowed stations، time windows وفق المتطلبات المتفق عليها.
- [ ] Audit log للأحداث الإدارية الأساسية.
- [ ] Dashboard Admin ببيانات DB فعلية، لا أرقام ثابتة.

### Pages / Routes
- `/admin/dashboard`
- `/admin/stations`, `/admin/stations/create`, `/admin/stations/{id}`, `/admin/stations/{id}/users`
- `/admin/companies`, `/admin/companies/create`, `/admin/companies/{id}`
- `/admin/users`, `/admin/users/{id}`
- `/admin/vehicles`, `/admin/drivers`
- `/admin/fuel-types`, `/admin/fuel-prices`
- `/admin/settings`, `/admin/audit-logs`

### Database areas
راجع الموجود أولًا؛ الجداول/المجالات المقترحة: users/roles/permissions، stations، companies، company/station user mappings، fuel_types، fuel_prices، vehicles، drivers، vehicle_policies، audit_logs.

### Acceptance Criteria
- [ ] Login يوجه المستخدم حسب دوره ويمنع غير المصرح.
- [ ] اختبارات تمنع Company A من رؤية Company B، وStation A من الوصول إلى Station B حتى بتغيير URL/ID.
- [ ] CRUD للبيانات الرئيسية مع validation، pagination، search/filter وحالات empty/loading/error.
- [ ] تاريخ الأسعار محفوظ ولا يتغير أثر العمليات التاريخية عند تعديل سعر جديد.
- [ ] الأحداث الإدارية الحساسة مسجلة.
- [ ] Dashboard مبني على بيانات فعلية.
- [ ] كل route حساس عليه middleware/policy/permission مناسب.

### Deliverables
تقرير baseline، ERD/schema summary، routes & permissions list، اختبارات ونتائجها، صور/وصف الشاشات، known issues.

---

# Phase 2 — Company Portal, Station Operations & POS Workflow
**الهدف:** إدارة أسطول العميل وتشغيل المحطة والعامل ورحلة التموين والتحقق قبل الخصم.

### Tasks
- [ ] Company portal وnavigation مع scope الشركة.
- [ ] Company dashboard: fleet counts واستهلاك/مؤشرات عندما توجد بيانات حقيقية.
- [ ] إدارة المركبات: إضافة/تعديل/تفاصيل وسياسات وربط بطاقة وإسناد سائق.
- [ ] إدارة السائقين: CRUD، status، المركبات، PIN reset/lock/unlock مع audit.
- [ ] NFC cards lifecycle: assign/activate/suspend/lost/replace/revoke/history. حماية secrets.
- [ ] Station portal: dashboard، workers، devices، company visibility وفق نطاق المحطة.
- [ ] Worker login، station/device binding، shift start/end، shift summary.
- [ ] POS screens: NFC scan، vehicle review، quantity، PIN، confirmation، receipt preview، history.
- [ ] Validation service: card، vehicle/driver/company status، fuel type، allowed station، GPS/geofence، limits، time window، eligibility.
- [ ] رسائل رفض واضحة برموز أسباب، دون كشف تفاصيل أمنية.
- [ ] NFC prototype على جهاز محدد؛ إن لم يوجد جهاز استخدم mock adapter للتطوير فقط، واذكر أنه ليس hardware verified.
- [ ] سجلات الشيفت والجهاز والعامل.
- [ ] Notifications groundwork/events.

### Routes
**Company**
- `/company/dashboard`
- `/company/vehicles`, `/company/vehicles/create`, `/company/vehicles/{id}`, `/company/vehicles/{id}/edit`
- `/company/drivers`, `/company/drivers/create`, `/company/drivers/{id}`
- `/company/cards`, `/company/cards/{id}`
- `/company/users`, `/company/roles`, `/company/settings`
- `/company/transactions`, `/company/transactions/{id}` (read view مبدئي)

**Station**
- `/station/dashboard`
- `/station/workers`, `/station/workers/create`, `/station/workers/{id}`
- `/station/devices`, `/station/devices/{id}`
- `/station/companies`

**Worker**
- `/worker/shift`, `/worker/shift/start`, `/worker/shift/summary`, `/worker/shift/end`
- `/worker/pos`, `/worker/pos/scan`, `/worker/pos/vehicle`, `/worker/pos/quantity`, `/worker/pos/pin`, `/worker/pos/confirm`
- `/worker/pos/receipt/{id}`, `/worker/history`

### Acceptance Criteria
- [ ] Company user يدير فقط fleet/drivers/cards/users التابعة لشركته وبحسب صلاحياته.
- [ ] تغييرات البطاقة authorized وaudited.
- [ ] العامل لا ينفذ POS بدون shift فعال ومحطة وجهاز معتمدين.
- [ ] POS يتحقق من card، vehicle، driver، fuel، company، station، GPS، limits، PIN.
- [ ] ثلاث محاولات PIN خاطئة تقفل السائق 15 دقيقة (تحقق من اعتماد القاعدة؛ اجعلها configurable إذا طلب).
- [ ] PIN محمي ولا يظهر في logs.
- [ ] كل rejection له reason code وسجل.
- [ ] POS flow responsive ومختبر على الجهاز المستهدف.
- [ ] لا تعرض خصمًا ماليًا مؤكدًا قبل ربط transaction engine في Phase 3.

### Deliverables
Company portal، Station operations، shift lifecycle، POS workflow، NFC/hardware report، validation test matrix، ERD/routes updated.

---

# Phase 3 — Transaction Engine, Wallet, Credit & Ledger
**الهدف:** تنفيذ التموين والخصم والحسابات بشكل ذري ومراجع ماليًا.

### Tasks
- [ ] وثّق state machine للمعاملة: initiated، pending (إن لزم)، approved/completed، rejected، failed، cancelled، reversed، transitions.
- [ ] Transaction service موحد؛ لا تكرر business logic في controllers أو واجهات.
- [ ] Validation/quote: quantity، price snapshot، total، account mode، limits، available balance/credit.
- [ ] Prepaid wallet: deposits، credits، debits؛ حدد مصدر الحقيقة للرصيد وآلية reconciliation.
- [ ] Credit: limit، outstanding، available، due dates/payment policy (تحتاج موافقة على التفاصيل).
- [ ] Atomic commit: transaction + ledger entries + balance update (إن وجد cached balance) داخل DB transaction مع locks.
- [ ] Idempotency key لكل request؛ إعادة الطلب لا تكرر المعاملة أو الخصم.
- [ ] Ledger append-only؛ لا تعديل/حذف قيود مالية مؤكدة.
- [ ] Reversal/adjustment linked إلى الأصل مع سبب ومستخدم وتوقيت.
- [ ] Snapshot للسعر والوقود والكمية والإجمالي والعملة والتوقيت.
- [ ] Receipt فيه transaction no، station، company، vehicle، driver، fuel، liters، unit price، total، worker، timestamp.
- [ ] Company wallet/statement/deposits/credit pages.
- [ ] Station sales/closing/transaction details.
- [ ] Admin wallets/ledger/deposits/adjustments/credit/settlements/reversal review.
- [ ] Notifications للنجاح، low balance، credit thresholds، rejects، reversals.
- [ ] Reconciliation report/command: ledger totals، balances، transactions، reversals.

### Routes
- `/admin/transactions`, `/admin/transactions/{id}`
- `/admin/wallets`, `/admin/ledger`, `/admin/deposits`, `/admin/adjustments`
- `/admin/credit`, `/admin/settlements`
- `/company/wallet`, `/company/statement`, `/company/credit`, `/company/transactions`
- `/station/sales`, `/station/closing`, `/station/transactions/{id}`
- `/worker/pos/receipt/{id}`

### Acceptance Criteria
- [ ] Successful transaction atomically records transaction and financial effects.
- [ ] Concurrent requests cannot overspend prepaid/credit.
- [ ] Same idempotency key returns same result, with no duplicate charge.
- [ ] Each financial event is traceable (actor/time/source/reference/audit).
- [ ] Price snapshot remains unchanged when current price changes.
- [ ] Reversal adds compensating entries and preserves original.
- [ ] Wallet and statement reconcile with ledger.
- [ ] Critical tests: success، rejection، retry، concurrency/locking حيث يمكن، reversal، prepaid، credit.

### Deliverables
State machine، finance policy، ERD، transaction engine، tests، wallets/credit/statements/receipts، reconciliation، security review.

---

# Phase 4 — Reports, Notifications, Hardening & Release
**الهدف:** تقارير وإشعارات وأمان وأداء وتجهيز تشغيل production.

### Tasks
- [ ] Reporting module with date ranges، station/company/vehicle/driver/fuel filters، aggregation، drilldown.
- [ ] Super Admin: sales، liters، stations/companies performance، rejects، balances، credit exposure، settlements، audit/security.
- [ ] Company: fleet consumption، vehicle/driver، fuel mix، station comparison، statement exports.
- [ ] Station: sales by shift/worker/device/fuel، liters، rejects، closing summary.
- [ ] PDF/Excel export مع RTL totals؛ queue للتقارير الكبيرة.
- [ ] Notification preferences & delivery: in-app؛ email/push/SMS فقط عند تجهيز provider credentials.
- [ ] Security review: IDOR/scope، rate limiting، session/token revocation، validation، file uploads، secrets، admin MFA decision.
- [ ] NFC security/hardware sign-off؛ لا تدّع authenticity validation دون إثبات scheme/keys implementation.
- [ ] Monitoring rules: PIN failures، unusual volumes، repeated declines، unusual time/location/device.
- [ ] Performance: pagination/indexes/eager loading/query review/cache safely.
- [ ] Full automated tests: RBAC، POS، finance integrity، exports، notifications، security.
- [ ] Deployment docs: environment، migrations، backups/restore rehearsal، queue/scheduler، SSL، logs، health checks.
- [ ] Release notes، known issues، demo seeds منفصلة عن production، user/admin guide.

### Acceptance Criteria
- [ ] Reports respect scopes and totals reconcile.
- [ ] Exports respect permissions and filters.
- [ ] Notifications safely queued/retried and contain no sensitive data.
- [ ] Security tests cover cross-company/station access and critical endpoints.
- [ ] Backup restore tested in non-production.
- [ ] Deployment from documented clean setup is repeatable.
- [ ] Critical test suites pass; remaining failures and limitations documented.
- [ ] Release checklist reviewed before production.

### Deliverables
Reports/exports، notifications، security/performance report، deployment runbook، backup/restore procedure، release candidate، release notes، test report.

---

## طريقة العمل داخل كل مرحلة (لا تتخطاها)
1. **Inspect:** افحص الملفات المرتبطة بالمهمة قبل تعديلها.
2. **Plan:** قدم task breakdown، الملفات المتوقعة، schema impact، risks.
3. **Implement:** نفّذ أجزاء صغيرة ومرتبة.
4. **Verify:** migrations في بيئة آمنة، tests، build/lint، manual checks عند الحاجة.
5. **Review:** راجع diff، secrets، ملفات غير مقصودة، regressions، authorization.
6. **Report:** اكتب ما تم بدقة، الملفات، routes، migrations، commands/tests ونتائجها، limitations، next steps.
7. **Stop:** لا تبدأ المرحلة التالية تلقائيًا؛ انتظر الموافقة.

## قالب تقرير نهاية المرحلة
- Status: Completed / Partially completed / Blocked
- Implemented: الميزات المنفذة بدقة
- UI Pages & Routes:
- Backend changes:
- Database / Migrations:
- Tests: الأمر + النتيجة الفعلية
- Security/scope checks:
- Files changed:
- Issues/assumptions/decisions needed:
- Phase readiness: هل جاهزة للمراجعة؟ وما الذي يمنع؟

## ممنوعات
- لا تنفذ المراحل الأربع مرة واحدة.
- لا تتجاوز الاختبارات أو تخفي فشلها.
- لا تستخدم mock data كبيانات إنتاجية.
- لا تنفذ خصمًا ماليًا في controller.
- لا تعتمد على frontend authorization.
- لا تسجل PIN/secret/token.
- لا تمسح معاملات أو audit logs.
- لا تنفذ offline transaction كخصم مؤكد دون تصميم وموافقة.
- لا تغير stack أو architecture بشكل جوهري دون تقرير وموافقة.
- إذا لا يوجد hardware، اذكر أن اختبار NFC/Printer الفعلي لم يتم.

---

## Prompt البداية (انسخه للايجنت)
> أنت مسؤول تنفيذ PetroFleet وفق ملف Agent Execution Plan. ابدأ Phase 1 فقط. أولًا افحص المشروع الحالي وقدّم baseline عن structure، framework/dependencies، routes، migrations، tests، والمشاكل. بعد ذلك اقترح plan تفصيلية للمرحلة الأولى والملفات والتغييرات والمخاطر. نفّذ Phase 1 بعد الفحص، واختبر ما نفذته فعليًا. لا تبدأ Phase 2. في النهاية املأ قالب التقرير: الميزات، routes، backend، database، الاختبارات ونتائجها الحقيقية، الصلاحيات، الملفات، المشاكل والقرارات المطلوبة، ومدى جاهزية المرحلة للمراجعة. لا تخترع نتائج ولا تتجاوز صلاحيات أو نطاق الشركة/المحطة.


## Backend-First Development Rule (Critical)

This project is primarily a backend system. Prioritize backend correctness, architecture, business rules, APIs, database integrity, security, and automated tests.

### Frontend is for testing only
- Use Blade templates with Bootstrap 5 RTL and minimal Vanilla JavaScript.
- Treat all frontend pages as temporary functional test screens, not final UI/UX or production design.
- Keep screens simple: forms, tables, status badges, action buttons, basic validation feedback, and JSON/API response inspection where useful.
- Do not spend time on elaborate styling, animations, dashboards, responsive polish, or visual redesign beyond usability needed for testing.
- Do not use Livewire, Tailwind CSS, or Alpine.js.
- Build backend functionality and tests first; create the simplest screen/API client needed to exercise each feature.
- Do not put business logic in Blade, JavaScript, or controllers. Keep it in Services / domain classes.
- Ensure APIs can be tested independently using Postman/Insomnia or automated tests; the test frontend must not be a dependency for core functionality.

### Backend implementation priorities
1. Database schema, foreign keys, unique constraints, indexes, and transaction boundaries.
2. Domain models, relationships, enums/state transitions, and clear ownership/scoping.
3. Form Requests and validation rules.
4. Services/actions containing business rules.
5. Controllers kept thin.
6. Authentication, authorization, policies, and tenant/company/station scoping.
7. API routes, consistent responses, and error handling.
8. Automated feature/unit tests for happy paths, failures, authorization, race conditions, idempotency, and financial integrity.
9. Minimal Bootstrap RTL test screens only after the backend endpoints and tests are in place.

### Phase completion criteria
A phase is not considered complete merely because screens look correct. It must include verified backend behavior, migrations, validation, authorization, relevant automated tests, and a concise test report. Any untested behavior or external hardware integration must be explicitly marked as unverified.
