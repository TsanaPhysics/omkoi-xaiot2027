# ร่างแผนการปรับปรุงระบบเพจอบรม ฐานข้อมูล ระบบจัดเก็บ และระบบหลังบ้าน
## โครงการอบรมเชิงปฏิบัติการ GLOBE xAIoT · โรงเรียนอมก๋อยวิทยาคม (omkoi-xaiot2027)

> **สถานะเอกสาร:** ฉบับร่างเพื่อพิจารณา (Draft Proposal v1.0)  
> **ต้นแบบอ้างอิง:** [Young Agri-Innovator (scirbru_praneet2026)](https://aidar.rbru.ac.th/scirbru_praneet2026/index.php)  
> **โปรเจกต์เป้าหมาย:** `omkoi-xaiot2027` — LEQs xAIoT · STI (โรงเรียนอมก๋อยวิทยาคม, 31 มกราคม 2570)  
> **มุมมองการออกแบบ:** นักพัฒนาระบบ (Systems Architect) ผสานนักฝึกอบรมผู้เชี่ยวชาญ (Training & Learning Experience Designer)

![สถาปัตยกรรมระบบเพจอบรม omkoi-xaiot2027](training-portal-blueprint.png)

---

## 1. บทวิเคราะห์เปรียบเทียบ: ต้นแบบ `scirbru_praneet2026` vs ระบบปัจจุบัน `omkoi-xaiot2027`

| มิติการพิจารณา | ต้นแบบ `scirbru_praneet2026` | ระบบปัจจุบัน `omkoi-xaiot2027` | แนวทางผสานและยกระดับ (Target Architecture) |
| :--- | :--- | :--- | :--- |
| **โครงสร้างหน้าหลัก & เมนู** | Navbar แบบ Glassmorphism + Dropdown 3 หมวด (`AI-Assistor`, `บทเรียน`, `ระบบประเมิน`) + ปุ่ม CTA เด่น + Mobile Bottom Nav + Gallery Lightbox | Navbar แบบแบน 9 ลิงก์เรียงแถวเดียว (เริ่มแน่นบนหน้าจอขนาดกลาง), มี Sections ครบแต่ยังไม่มีจุดลงทะเบียน/ตรวจสอบรายชื่อ และยังไม่มีแกลเลอรี | ปรับ Navbar เป็น **Dropdown 3–4 หมวดที่เป็นระบบ** + ปุ่ม CTA เด่น (`Smart Farm สด ↗`) + เพิ่มแถบ **One-Day Guided Journey** 5 ขั้นตอนบนหน้าแรก |
| **วงจรการอบรม (Training Lifecycle)** | ครบวงจร: ประกาศรายชื่อ (`assessment.php`), `pretest.php`, `posttest.php`, `evaluation.php`, `certificate.php`, `sys_report.php` | มี `quiz.php` (รวม pre/post), `evaluation.php`, `certificate.php` (แบบ DRAFT พิมพ์ชื่อเอง), ยังไม่มีระบบรายชื่อผู้เข้าอบรมและรายงานสรุป | เชื่อมทุกขั้นตอนเข้ากับ **รหัสผู้เข้าอบรม (4-Digit PIN)** เพื่อให้ Pre-test, เช็กชื่อ 4 ฐาน, Post-test, แบบประเมิน และเกียรติบัตรจริงเชื่อมโยงกันรายบุคคล |
| **ฐานข้อมูล (Database)** | มีระบบเก็บข้อมูลการประเมินและรายงานผล | มี 7 ตารางปนกันใน `omkoi_xaiot2027` (3 ตารางอบรม + 4 ตาราง Smart Farm เดิม), ไม่มีตารางผู้เข้าอบรม/เช็กชื่อ/เกียรติบัตร/สื่อการสอน | แยก Namespace ชัดเจนเป็นชุดตารางอบรม (`tr_*`) 9 ตารางแบบ Normalized เชื่อม Foreign Key และแยกขาดจากโมดูล `smartfarm/` |
| **ระบบหลังบ้าน (Admin Portal)** | มี `admin_index.php` และ `sys_report.php` แยกชัดเจนสำหรับผู้จัดอบรม | **ยังไม่มีระบบหลังบ้านสำหรับงานอบรม** (มีเฉพาะ `smartfarm/admin.php` สำหรับจัดการฮาร์ดแวร์ฟาร์ม) | สร้าง **`admin/` (Training Admin Portal)** พร้อมระบบ Auth/RBAC, นำเข้ารายชื่อ 40 คน, เปิด-ปิดแบบทดสอบ, เช็กชื่อ, จัดการภาพ/เอกสาร และออก **`sys_report.php`** |
| **ระบบจัดเก็บไฟล์ (Storage)** | เก็บภาพกิจกรรม 32 ภาพในโปรเจกต์พร้อม Modal Lightbox | มี `docs-pdf/` 5 เล่ม และ `assets/images/field/` แต่ยังไม่มีโฟลเดอร์อัปโหลดและฐานข้อมูลกำกับไฟล์ | จัดโครงสร้าง `storage/uploads/` แยกหมวด (`gallery`, `materials`, `certificates`, `avatars`) พร้อมตารางเมทาดาต้าและระบบป้องกันความปลอดภัย |
| **ประสิทธิภาพและความเสถียร** | ใช้ `cdn.tailwindcss.com` (ไม่เหมาะกับ Production/เน็ตช้า), ผสม `.html`/`.php`, มีจุดอ่อน `opacity: 0` scroll-reveal และลิงก์เมนูมือถือไม่ตรงเดสก์ท็อป | Pure PHP Templates + CSS แยกหน้า ไม่พึ่ง CDN หนัก, มีโมดูล `smartfarm/` และ `diagnostics.php` ที่ใช้งานจริงได้ | คงจุดแข็ง **Zero-CDN / Offline-Resilient** ของ `omkoi-xaiot2027` (เหมาะกับพื้นที่สูง อ.อมก๋อย) และแก้จุดอ่อนทางเทคนิคของต้นแบบทั้งหมด |

---

## 2. ความเห็นและข้อเสนอแนะจากมุมมองผู้เชี่ยวชาญ

### 2.1 มุมมองนักพัฒนาระบบ (Systems Architect & Full-Stack Developer)
1. **อย่าโคลนแค่หน้าตา — ต้องแก้สถาปัตยกรรมข้อมูลให้เชื่อมถึงกัน (Learner-Centric Schema):**  
   ปัจจุบัน `workshop_quiz_results` เก็บแค่ `participant_name` แบบพิมพ์อิสระ ส่งผลให้วิเคราะห์ความก้าวหน้ารายบุคคล (Paired Pre-test vs Post-test) ไม่ได้ หากนักเรียนสะกดชื่อต่างกันแม้แต่ตัวเดียว ควรสร้างตารางกลาง `tr_participants` เป็นศูนย์กลางแล้วเชื่อมทุกกิจกรรมด้วย `participant_id`
2. **แยกขอบเขต "ระบบอบรม" ออกจาก "ระบบควบคุมฟาร์มจริง" (Clean Decoupling):**  
   โมดูล `smartfarm/` ที่พัฒนาไว้แล้วมีโครงสร้างที่ดีและเป็นอิสระ ควรคงความอิสระนั้นไว้ และให้ตารางระบบอบรมใหม่ใช้คำนำหน้า `tr_*` ทั้งหมด โดยหน้าเพจหลักสามารถดึงข้อมูลจาก `smartfarm/api/public.php` มาแสดงเป็น Live Widget ได้โดยไม่ผูกติดกันที่ระดับโค้ด
3. **ออกแบบให้ทนทานต่ออินเทอร์เน็ตพื้นที่สูง (Offline-Resilient / Low-Bandwidth First):**  
   อ.อมก๋อย อาจมีช่วงสัญญาณอินเทอร์เน็ตช้าหรือหลุดเป็นระยะ จึงไม่ควรนำ `cdn.tailwindcss.com` แบบต้นแบบมาใช้ แต่ให้ใช้ Local CSS Design System ที่เบาและโหลดเร็ว (พร้อม fallback font และ Local SVG icons) รวมถึงสามารถรันผ่าน Local Wi-Fi (XAMPP/LAN) ในห้องอบรมได้ทันทีหากอินเทอร์เน็ตออกนอกล่ม
4. **ความปลอดภัยมาตรฐาน Production:**  
   ระบบหลังบ้าน `admin/` ต้องใช้ Session Cookie ที่ตั้งค่า `HttpOnly`, `SameSite=Lax`, รหัสผ่านแบบ `password_hash()` (bcrypt/argon2), CSRF Token ทุกฟอร์ม, Prepared Statements 100%, และป้องกันการอัปโหลดไฟล์อันตรายใน `storage/uploads/` (ตรวจ MIME type จริง + ปิด PHP execution ด้วย `.htaccess`)

### 2.2 มุมมองนักฝึกอบรมผู้เชี่ยวชาญ (Training & Learning Experience Designer)
1. **ปรับบริบทจาก "อบรม 3 วัน" (ต้นแบบ) เป็น "อบรมเชิงปฏิบัติการเข้มข้น 1 วัน 4 ฐานหมุนเวียน":**  
   นักเรียน 40 คน (2 กลุ่ม ๆ ละ 20 คน) ต้องหมุนเวียน 4 ฐานภายในเวลา 08.00–16.00 น. ดังนั้นหน้าหลักต้องลดภาระการคลิกหา (Cognitive Load) ด้วย **แถบนำทาง 5 ขั้นตอน (Training Journey Bar)** ที่บอกได้ทันทีว่าตอนนี้ถึงขั้นตอนไหนแล้ว
2. **ระบบยืนยันตัวตนนักเรียนแบบไร้แรงเสียดทาน (Frictionless 4-Digit PIN):**  
   ไม่บังคับให้นักเรียนสมัครสมาชิกด้วยอีเมลและตั้งรหัสผ่าน (ซึ่งมักเสียเวลาหน้างาน 15–20 นาที) แต่ให้ครู/ผู้จัดนำเข้ารายชื่อนักเรียน 40 คนล่วงหน้า ระบบจะสร้าง **รหัสประจำตัวสั้น (เช่น `OM01`–`OM40`) หรือ PIN 4 หลัก** แปะบนป้ายชื่อ เมื่อนักเรียนกรอกรหัสครั้งเดียว ระบบจะจดจำตลอดทั้งวันทั้งตอนทำ Pre-test, ส่งใบงาน, ทำ Post-test และรับเกียรติบัตร
3. **เกียรติบัตรฉบับจริงแบบมีเงื่อนไขและตรวจสอบได้ (Gated & Verifiable Certificate):**  
   เปลี่ยนจากเกียรติบัตร DRAFT ที่ใครก็พิมพ์ชื่อได้ เป็นเกียรติบัตรจริงที่มี **เลขที่เอกสารรันอัตโนมัติ** (เช่น `LEQS-OMKOI-2570-001`) พร้อม **QR Code ตรวจสอบความถูกต้อง (`verify.php?code=...`)** โดยระบบจะปลดล็อกให้ดาวน์โหลดเมื่อนักเรียนทำครบตามเกณฑ์ที่ผู้จัดกำหนด (เช่น Pre-test + Post-test + แบบประเมิน)
4. **เชื่อมคลังเอกสาร PDF 5 เล่ม (`docs-pdf/`) เข้ากับแต่ละฐานปฏิบัติการโดยตรง:**  
   นำเอกสาร PDF คุณภาพสูงที่มีอยู่แล้วทั้ง 5 เรื่อง มาจัดหมวดหมู่ผูกกับฐานที่ 1–4 ในฐานข้อมูล `tr_materials` เพื่อให้ดาวน์โหลดได้ทั้งจากหน้าหลัก หน้าคู่มือ และบันทึกสถิติการเข้าถึงไว้ในรายงานสรุปผล
5. **รายงานผลการดำเนินงานอัตโนมัติ (`sys_report.php`) สำหรับส่งแหล่งทุนและมหาวิทยาลัย:**  
   วิทยากรและผู้บริหารโครงการไม่ต้องมานั่งรวมคะแนนใน Excel เองหลังจบงาน ระบบคำนวณให้อัตโนมัติทันทีทั้ง **จำนวนผู้เข้าอบรมจริง, คะแนนเฉลี่ย Pre-test vs Post-test, ค่า Normalized Gain (`<g>`), ผลประเมินความพึงพอใจ 4 ด้าน (Mean / S.D.), สถิติการตรวจระบบเดิม HandySense และสรุปข้อเสนอแนะ** พร้อมปุ่มพิมพ์รายงาน PDF / Export CSV

---

## 3. สถาปัตยกรรมระบบโดยรวม (System Architecture)

```mermaid
flowchart TB
    subgraph Public["🌐 หน้าเพจหลักและฝั่งผู้เข้าอบรม (Public & Learner Portal)"]
        HOME["index.php<br/>Hero + Live Schedule + Journey Bar<br/>4 ฐาน + คลังสื่อ + แกลเลอรี"]
        AUTH_S["ยืนยันตัวตนนักเรียน<br/>(รหัส OM01-OM40 / PIN 4 หลัก)"]
        LEARN["หมวดเรียนรู้ & เครื่องมือ<br/>assembly · coding · project<br/>diagnostics · ai_assistant · materials"]
        ASSESS["หมวดประเมินผล<br/>participants (รายชื่อ) · pretest · posttest<br/>evaluation · certificate · verify"]
    end

    subgraph Admin["🔐 ระบบหลังบ้านผู้จัดอบรม (admin/)"]
        DASH["admin/index.php<br/>Dashboard ภาพรวมเรียลไทม์"]
        M_PART["จัดการผู้เข้าอบรม 40 คน<br/>Import CSV · จัดกลุ่ม 1-2 · เช็กชื่อฐาน"]
        M_QUIZ["จัดการคลังข้อสอบ<br/>เปิด-ปิด Pre/Post · ดูคะแนนรายคน"]
        M_CONTENT["จัดการสื่อ PDF & แกลเลอรี<br/>อัปโหลดภาพ · ผูกเอกสารกับฐาน"]
        M_CERT["อนุมัติเกียรติบัตร & เลขที่เอกสาร"]
        REPORT["sys_report.php<br/>รายงานสรุปผลโครงการ + Export PDF/CSV"]
    end

    subgraph Core["🗄️ ฐานข้อมูลและคลังจัดเก็บ (Database & Storage)"]
        DB[("MySQL: omkoi_xaiot2027<br/>ตารางชุด tr_* (9 ตาราง)")]
        FS["storage/uploads/<br/>gallery · materials · certificates"]
    end

    subgraph Decoupled["🌱 โมดูลแยกอิสระ (Decoupled Module)"]
        SF["smartfarm/<br/>Live Cockpit + ESP32 Ingest + Admin"]
    end

    HOME --> AUTH_S
    AUTH_S --> LEARN
    AUTH_S --> ASSESS
    LEARN --> DB
    ASSESS --> DB
    HOME -.->|"ดึงค่าเซนเซอร์สด (Read-only API)"| SF
    DASH --> M_PART & M_QUIZ & M_CONTENT & M_CERT & REPORT
    M_PART & M_QUIZ & M_CONTENT & M_CERT & REPORT --> DB
    M_CONTENT & M_CERT --> FS
    LEARN & ASSESS --> FS
```

---

## 4. การออกแบบฐานข้อมูลใหม่ (Database Schema Design — ชุดตาราง `tr_*`)

ออกแบบให้รองรับงานอบรมแบบครบวงจร โดยไม่กระทบตาราง `sf_*` ของโมดูล Smart Farm:

```mermaid
erDiagram
    tr_users ||--o{ tr_audit_logs : logs
    tr_participants ||--o{ tr_attendance : checks_in
    tr_participants ||--o{ tr_quiz_attempts : submits
    tr_participants ||--o{ tr_project_submissions : submits
    tr_participants ||--o| tr_certificates : earns
    tr_quiz_questions ||--o{ tr_quiz_answers : referenced_by
    tr_quiz_attempts ||--o{ tr_quiz_answers : contains

    tr_users {
        int id PK
        varchar username UK
        varchar password_hash
        varchar full_name
        enum role "admin|speaker|staff"
        tinyint is_active
        timestamp last_login_at
    }

    tr_participants {
        int id PK
        varchar student_code UK "เช่น OM01-OM40"
        varchar pin_code "PIN 4 หลัก"
        varchar prefix "ด.ช./ด.ญ./นาย/นางสาว"
        varchar full_name
        varchar class_level "ม.1-ม.6"
        tinyint group_no "1 หรือ 2"
        enum status "registered|checked_in|completed"
        timestamp checked_in_at
    }

    tr_attendance {
        bigint id PK
        int participant_id FK
        tinyint station_no "0=ลงทะเบียน, 1-4=ฐาน"
        timestamp checked_at
        int checked_by FK
    }

    tr_quiz_questions {
        int id PK
        tinyint station_no "1-4 หรือ 5=HandySense"
        text prompt
        json options_json
        char correct_option "A|B|C|D"
        text explanation
        tinyint is_active
    }

    tr_quiz_attempts {
        bigint id PK
        int participant_id FK
        enum quiz_type "pretest|posttest"
        tinyint score
        tinyint total_questions
        int duration_sec
        timestamp submitted_at
    }

    tr_quiz_answers {
        bigint id PK
        bigint attempt_id FK
        int question_id FK
        char selected_option
        tinyint is_correct
    }

    tr_evaluations {
        bigint id PK
        varchar anonymous_token UK "กันส่งซ้ำแต่ไม่ระบุตัวตน"
        tinyint group_no
        tinyint organization
        tinyint learning
        tinyint hands_on
        tinyint overall
        text feedback
        timestamp created_at
    }

    tr_certificates {
        int id PK
        int participant_id FK
        varchar cert_no UK "LEQS-OMKOI-2570-001"
        varchar verify_token UK
        enum status "pending|approved|revoked"
        timestamp issued_at
        int approved_by FK
    }

    tr_materials {
        int id PK
        tinyint station_no "0=ทั่วไป, 1-4=ฐาน"
        varchar title
        varchar category "pdf|video|slide|code"
        varchar file_path
        int download_count
        tinyint is_published
    }

    tr_gallery {
        int id PK
        varchar title
        varchar caption
        varchar file_path
        varchar thumb_path
        tinyint station_no
        int sort_order
        tinyint is_published
    }

    tr_settings {
        varchar setting_key PK "pretest_open, posttest_open, cert_auto_issue ฯลฯ"
        varchar setting_value
        timestamp updated_at
    }
```

> **หมายเหตุเรื่องความเป็นส่วนตัว (PDPA & Anonymous Evaluation):**  
> ตาราง `tr_evaluations` จะ **ไม่เก็บ `participant_id` โดยตรง** เพื่อให้แบบประเมินความพึงพอใจยังคงเป็นความลับตามหลักจริยธรรมการประเมิน แต่ใช้ `anonymous_token` (Hash แบบทางเดียว) เพื่อป้องกันการส่งแบบประเมินซ้ำ และใช้ยืนยันว่านักเรียนทำแบบประเมินครบเงื่อนไขรับเกียรติบัตรแล้ว

---

## 5. โครงสร้างการจัดเก็บไฟล์และโค้ด (Storage & Directory Architecture)

ปรับปรุงโครงสร้างโฟลเดอร์ให้แยกส่วน **Public Pages**, **Training Admin**, **API**, **Storage**, และ **Decoupled Smart Farm** ออกจากกันอย่างชัดเจน:

```text
omkoi-xaiot2027/
├── index.php                       # หน้าเพจหลัก (ปรับผังตามต้นแบบ + Journey Bar + Gallery)
├── sys_report.php                  # รายงานสรุปผลการดำเนินงานโครงการ (Public/Executive Summary + Print PDF)
├── verify.php                      # หน้าตรวจสอบความถูกต้องเกียรติบัตรผ่าน QR Code
│
├── admin/                          # [ใหม่] ระบบหลังบ้านงานอบรม (Training Admin Portal)
│   ├── login.php                   # เข้าสู่ระบบผู้ดูแล/วิทยากร
│   ├── logout.php
│   ├── index.php                   # Dashboard ภาพรวมสด (ผู้เช็กชื่อ, Pre/Post Gain, ความพึงพอใจ)
│   ├── participants.php            # จัดการรายชื่อ 40 คน, Import CSV, แบ่งกลุ่ม, พิมพ์บัตร PIN
│   ├── attendance.php              # เช็กชื่อลงทะเบียนและเช็กชื่อเข้าฐาน 1–4 (รองรับสแกน QR/คลิกเร็ว)
│   ├── quizzes.php                 # จัดการคลังข้อสอบ + สวิตช์เปิด-ปิด Pre-test / Post-test
│   ├── materials.php               # จัดการเอกสาร PDF (เชื่อม docs-pdf/) และวิดีโอ
│   ├── gallery.php                 # อัปโหลดและจัดเรียงภาพกิจกรรม
│   ├── certificates.php            # ตรวจสอบเงื่อนไข อนุมัติ และออกเลขที่เกียรติบัตร
│   └── settings.php                # ตั้งค่าวันอบรม, ผู้ลงนาม, เปิด-ปิดแต่ละโมดูล
│
├── api/                            # API ฝั่งอบรม (JSON + CSRF)
│   ├── student_session.php         # ยืนยันตัวตนนักเรียนด้วยรหัส/PIN 4 หลัก
│   ├── training_stats.php          # ดึงสถิติสดสำหรับหน้าแรกและ Dashboard
│   ├── materials_download.php      # นับยอดดาวน์โหลดเอกสาร PDF อย่างปลอดภัย
│   └── admin_actions.php           # Endpoints สำหรับงานหลังบ้าน (Toggle สถานะ, เช็กชื่อ ฯลฯ)
│
├── pages/                          # หน้าเพจฝั่งผู้เข้าอบรม (ใช้ PHP Layout เดียวกันทั้งหมด)
│   ├── participants.php            # ประกาศรายชื่อผู้เข้าอบรมและกลุ่ม (เทียบเท่า assessment.php)
│   ├── assembly.php                # คู่มือประกอบและเตรียมฐานทั้ง 4 ฐาน
│   ├── coding.php                  # บทเรียนและตัวจำลองตรรกะควบคุม GLOBE xAIoT
│   ├── project.php                 # ใบงานออกแบบโครงงาน (อัปเกรดให้บันทึกลง DB ได้)
│   ├── diagnostics.php             # ศูนย์ตรวจทดสอบระบบเดิม HandySense
│   ├── materials.php               # คลังเอกสาร PDF 5 เล่ม และวิดีโอประกอบฐาน
│   ├── ai_assistant.php            # ผู้ช่วยตอบคำถาม FAQ / AI Coding Guide
│   ├── pretest.php                 # แบบทดสอบก่อนเรียน (แยก route ชัดเจนหรือใช้ engine ร่วมกับ posttest)
│   ├── posttest.php                # แบบทดสอบหลังเรียน (ปลดล็อกเมื่อวิทยากรเปิด)
│   ├── evaluation.php              # แบบประเมินความพึงพอใจ (Anonymous + ป้องกันส่งซ้ำ)
│   └── certificate.php             # ดาวน์โหลดเกียรติบัตรจริง (พร้อมเลขที่เอกสาร & QR Verify)
│
├── includes/
│   ├── config/                     # ตั้งค่ากลาง, DB Connection, Auth Helper, CSRF Helper
│   ├── layout/                     # header.php (Dropdown 3 หมวด), footer.php, admin_layout.php
│   └── sections/                   # ส่วนประกอบหน้าแรก (hero, journey, metrics, stations, schedule, speakers, gallery, ...)
│
├── storage/                        # [ใหม่] พื้นที่จัดเก็บไฟล์อัปโหลดและเอกสารส่งออก
│   ├── .htaccess                   # ปิดการรันสคริปต์ PHP ในโฟลเดอร์ storage
│   ├── uploads/
│   │   ├── gallery/                # ภาพกิจกรรม (ต้นฉบับ + Thumbnail)
│   │   ├── materials/              # เอกสารประกอบการอบรม (ย้าย/เชื่อมจาก docs-pdf/)
│   │   └── signatures/             # ลายเซ็นดิจิทัลสำหรับเกียรติบัตร
│   └── exports/                    # ไฟล์ CSV/PDF ที่ระบบสร้างชั่วคราว
│
├── database/
│   ├── schema_training.sql         # สคีมาชุดตาราง tr_* พร้อม Seed ข้อสอบ 12 ข้อ + เอกสาร PDF 5 เล่ม
│   └── migrations/                 # สคริปต์อัปเกรดจาก schema เดิมอย่างปลอดภัย
│
└── smartfarm/                      # [คงเดิม] โมดูลควบคุมฟาร์มจริงแยกอิสระ 100%
```

---

## 6. การออกแบบหน้าเพจหลัก (`index.php`) โดยยึดต้นแบบและปรับให้เหมาะกับอมก๋อย

### 6.1 โครงสร้างเมนูนำทาง (Navbar — ปรับจาก 9 ลิงก์แบนเป็น Dropdown 3 หมวด + CTA)
อ้างอิงจาก `scirbru_praneet2026` แต่ปรับให้กระชับและตรงกับงานอบรมอมก๋อย:
1. **หน้าหลัก** (`index.php`)
2. **Dropdown: บทเรียนและเครื่องมือ**
   - คู่มือ 4 ฐานปฏิบัติการ (`pages/assembly.php`)
   - คลังเอกสาร PDF 5 เล่ม (`pages/materials.php`)
   - ทดลองตรรกะควบคุม AIoT (`pages/coding.php`)
   - ตรวจระบบเดิม HandySense (`pages/diagnostics.php`)
   - ใบงานออกแบบโครงงาน (`pages/project.php`)
   - ผู้ช่วยตอบคำถาม (`pages/ai_assistant.php`)
3. **Dropdown: ระบบประเมินและเกียรติบัตร**
   - ประกาศรายชื่อและกลุ่ม (`pages/participants.php`)
   - แบบทดสอบก่อนเรียน Pre-test (`pages/pretest.php`)
   - แบบทดสอบหลังเรียน Post-test (`pages/posttest.php`)
   - แบบประเมินความพึงพอใจ (`pages/evaluation.php`)
   - รับเกียรติบัตรออนไลน์ (`pages/certificate.php`)
   - รายงานผลการดำเนินงาน (`sys_report.php`)
4. **ภาพกิจกรรม** (`#gallery`)
5. **ปุ่ม CTA เด่น (Pill Button):** `🌱 Smart Farm สด ↗` (`smartfarm/index.php`)
6. **Footer:** เพิ่มลิงก์ `🔐 ผู้ดูแลระบบ (Admin)` → `admin/login.php` และ `📊 รายงานผลโครงการ` → `sys_report.php`

### 6.2 ลำดับ Section บนหน้าแรก (Section Flow)
1. **Hero Banner (Dark Emerald-Slate Theme):** ชื่อโครงการเต็ม, วันที่ 31 ม.ค. 2570, ปุ่ม CTA คู่ (`เริ่มเส้นทางอบรม` / `ตรวจสอบรายชื่อ & กลุ่ม`) + การ์ด Live Farm Preview
2. **One-Day Guided Journey Bar (ส่วนเพิ่มใหม่สำหรับนักฝึกอบรม):** แถบ 5 ขั้นตอน (`1. เช็กชื่อ/ดูกลุ่ม → 2. Pre-test → 3. เรียนรู้ 4 ฐาน → 4. Post-test & ประเมิน → 5. รับเกียรติบัตร`) ที่แสดงสถานะเปิด/ปิดจริงจาก `tr_settings`
3. **Key Metrics & School Context:** สถิติภาพรวมโครงการ (40 นักเรียน · 2 กลุ่ม · 4 ฐาน · 5 คู่มือ PDF) + ข้อมูลโรงเรียนอมก๋อยวิทยาคม
4. **4 ฐานปฏิบัติการ GLOBE xAIoT:** การ์ด 4 ฐาน พร้อมลิงก์ตรงไปยังเอกสาร PDF ของแต่ละฐาน
5. **Realtime Interactive Schedule:** ตารางกำหนดการ 08.00–16.00 น. พร้อมระบบจับเวลาสด (`Countdown` → `LIVE` → `เสร็จสิ้น`)
6. **Live Smart Farm Widget:** แสดงค่าเซนเซอร์ล่าสุดจาก `smartfarm/api/public.php` พร้อมปุ่มเข้าสู่หน้าควบคุมเต็มรูปแบบ
7. **คณะวิทยากร LEQS RBRU & คลังสื่อการสอน:** การ์ดวิทยากร 4 ท่าน + การ์ดเอกสาร PDF 5 เล่มพร้อมยอดดาวน์โหลด
8. **แกลเลอรีภาพกิจกรรม (`#gallery`):** แสดงภาพจาก `tr_gallery` พร้อม Modal Lightbox (ซ่อนหรือแสดงภาพภาคสนามจริงจาก `assets/images/field/` ก่อนวันอบรม และอัปโหลดภาพวันงานเพิ่มได้ทันทีผ่านหลังบ้าน)
9. **Footer:** ข้อมูลหน่วย LEQS, ลิงก์ด่วน, ลิงก์ `admin/login.php` และแผนที่โรงเรียนอมก๋อยวิทยาคม

---

## 7. แผนการดำเนินงานเป็นระยะ (Phased Implementation Roadmap)

| ระยะ (Phase) | เป้าหมายหลัก | งานที่จะดำเนินการ | ผลลัพธ์ที่ได้ (Deliverables) |
| :--- | :--- | :--- | :--- |
| **Phase 1: ฐานข้อมูลและโครงสร้างแกนกลาง** | วางรากฐาน DB, Storage และระบบยืนยันตัวตน | สร้าง `database/schema_training.sql` (ชุดตาราง `tr_*`), สคริปต์ migration จากตารางเดิม, โฟลเดอร์ `storage/uploads/` + `.htaccess`, ระบบ Auth สำหรับ Admin และ PIN Session สำหรับนักเรียน | ฐานข้อมูลพร้อม Seed ข้อสอบ 12 ข้อ + PDF 5 เล่ม + บัญชี Admin เริ่มต้น |
| **Phase 2: ปรับโฉมหน้าเพจหลัก & เมนูนำทาง** | ยกระดับ UX ตามต้นแบบ `scirbru_praneet2026` | ปรับ `header.php` (Dropdown 3 หมวด + Mobile Bottom Nav), ปรับ `index.php` เพิ่ม Journey Bar, Live Metrics, แกลเลอรี Lightbox, และหน้า `pages/materials.php` เชื่อม `docs-pdf/` | หน้าเพจหลักโฉมใหม่ที่โหลดเร็ว ไม่ง้อ CDN และใช้งานง่ายบนมือถือ |
| **Phase 3: เชื่อมวงจรการอบรมรายบุคคล** | เชื่อมทุกกิจกรรมด้วยรหัสนักเรียน | สร้าง `pages/participants.php`, แยก/อัปเกรด `pretest.php` & `posttest.php` (ดึงข้อสอบจาก DB + เก็บคำตอบรายข้อ), อัปเกรด `evaluation.php` (Anonymous Token), สร้าง `certificate.php` + `verify.php` (QR Code) | วงจรอบรมสมบูรณ์ ตั้งแต่เช็กชื่อจนถึงรับเกียรติบัตรจริงที่ตรวจสอบได้ |
| **Phase 4: ระบบหลังบ้านและรายงานสรุปผล** | สร้างเครื่องมือให้วิทยากรและผู้บริหาร | พัฒนา `admin/` ครบทุกโมดูล (Dashboard, Participants CSV Import, Attendance, Quiz Toggle, Gallery/Materials Upload, Cert Approval) และสร้าง `sys_report.php` คำนวณ Normalized Gain + Print PDF | ระบบหลังบ้านใช้งานจริงวันอบรมได้ทันที และออกรายงานสรุปผลอัตโนมัติ |
| **Phase 5: ทดสอบภาคสนามและจำลองวันอบรม** | ตรวจสอบความเสถียรและความปลอดภัย | ทดสอบจำลองผู้เข้าอบรม 40 คนพร้อมกัน, ทดสอบโหมด Offline/LAN บน XAMPP, ตรวจ CSRF/SQLi/Upload Security และทดสอบพิมพ์เกียรติบัตร + รายงานผล | ระบบพร้อมใช้งานจริงวันที่ 31 มกราคม 2570 |

---

## 8. ประเด็นที่ขอความเห็นชอบก่อนเริ่มลงมือพัฒนา

1. **รูปแบบการยืนยันตัวตนนักเรียนวันอบรม:** เห็นชอบให้ใช้ระบบ **รหัสนักเรียน/PIN 4 หลัก** (นำเข้ารายชื่อ 40 คนล่วงหน้า) หรือต้องการให้เปิดรับลงทะเบียนหน้างานเพิ่มเติมด้วยหรือไม่?
2. **เงื่อนไขการรับเกียรติบัตร:** ต้องการให้ระบบ **ปลดล็อกอัตโนมัติ** ทันทีที่ทำ Pre-test + Post-test + แบบประเมินครบ หรือต้องการให้ **วิทยากรกดอนุมัติจากหลังบ้าน** ก่อนจึงจะดาวน์โหลดได้?
3. **ฐานข้อมูล:** ต้องการให้สร้างตารางชุด `tr_*` ไว้ในฐานข้อมูล `omkoi_xaiot2027` เดิม (ร่วมกับ `sf_*`) หรือต้องการแยกเป็นฐานข้อมูลใหม่สำหรับระบบอบรมโดยเฉพาะ?
4. **ความเร่งด่วน:** ต้องการให้เริ่มลงมือพัฒนาทันทีตั้งแต่ **Phase 1–2** (ฐานข้อมูล + หน้าเพจหลัก + คลังเอกสาร PDF) หรือต้องการปรับแก้รายละเอียดในร่างแผนนี้ก่อนครับ?
