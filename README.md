# LEQs xAIoT - STI

เว็บไซต์โครงการอบรมเชิงปฏิบัติการการประยุกต์ใช้อินเทอร์เน็ตของสรรพสิ่งและปัญญาประดิษฐ์ (AIoT) ในสมาร์ทฟาร์ม เชื่อมโยงการตรวจวัดสิ่งแวดล้อมภายใต้การเปลี่ยนแปลงสภาพภูมิอากาศ (GLOBE xAIoT) โครงการอัจฉริยะเกษตรประณีตในโรงเรียน (Science Technology Innovation : STI) สำหรับโรงเรียนอมก๋อยวิทยาคม (วันที่ 31 มกราคม พ.ศ. 2570) โดยหน่วยบริการวิเคราะห์คุณภาพสิ่งแวดล้อมเพื่อท้องถิ่น (LEQS) คณะวิทยาศาสตร์และเทคโนโลยี มหาวิทยาลัยราชภัฏรำไพพรรณี พัฒนาด้วย PHP templates, CSS และ JavaScript แบบไม่ใช้ framework

## โครงสร้าง

```text
assets/
  css/                 สไตล์หลักและสไตล์เฉพาะหน้า
  js/                  พฤติกรรมฝั่งเบราว์เซอร์
includes/
  layout/              ส่วนหัวและท้ายเว็บที่ใช้ซ้ำ
  sections/            ส่วนประกอบของหน้าแรก แยกตามเนื้อหา
  database/            การเชื่อมต่อฐานข้อมูล
pages/                 หน้าแยก เช่น คู่มือ บทเรียน แบบประเมิน และเครื่องมือ
database/              SQL schema สำหรับตั้งค่าฐานข้อมูล
includes/sections/learning.php  การ์ดบทเรียนและลิงก์เครื่องมือในหน้าแรก
assets/images/         ภาพประกอบที่จัดเก็บในโปรเจกต์
index.php              จุดเริ่มต้นและตัวประกอบหน้าแรก
```

## เปิดเว็บไซต์

วางโฟลเดอร์นี้ไว้ใต้ `htdocs` แล้วเปิดผ่าน Apache ของ XAMPP เช่น
`http://localhost/omkoi-xaiot2027/`

โลโก้หน่วยบริการวิเคราะห์สิ่งแวดล้อมเพื่อท้องถิ่น LEQs อยู่ที่
`assets/images/leqs-environmental-service-logo.svg` เป็นไฟล์เวกเตอร์ที่ปรับขนาดได้โดยไม่เสียความคมชัด
ชื่อเต็มภาษาอังกฤษคือ **Local Environmental Quality Service** (LEQs)
โลโก้หน่วย **LEQs xAIoT** อยู่ที่ `assets/images/leqs-xaiot-logo.svg` และแสดงในส่วนหัวและท้ายเว็บทุกหน้า

## เพิ่มหน้าใหม่

1. สร้างไฟล์ PHP ใน `pages/` และกำหนด `$isHomePage = false` กับ `$pageTitle`
2. เรียก `includes/layout/header.php` ก่อนเนื้อหา และ `includes/layout/footer.php` หลังเนื้อหา
3. เพิ่ม CSS เฉพาะหน้านั้นใน `assets/css/` และกำหนด `$pageStylesheet`
4. เพิ่มลิงก์ไปยังหน้าใหม่ใน `includes/layout/header.php`

## ตั้งค่าระบบฐานข้อมูล (แบบประเมินและแบบทดสอบ)

1. นำเข้า `database/schema.sql` ผ่าน phpMyAdmin หรือ MySQL เพื่อสร้างฐานข้อมูล `omkoi_xaiot2027` และตารางทั้งหมด (`activity_evaluations`, `workshop_quiz_results`, `workshop_diagnostics`, `sf_devices`, `sf_sensor_readings`, `sf_switches`, `sf_control_logs`) พร้อมข้อมูลเริ่มต้นอุปกรณ์ `OMKOI-GH01`
2. สำหรับการติดตั้งจริง (Production) ให้กำหนด environment variables ให้ Apache/PHP:
   - `SMARTFARM_DB_DSN` เช่น `mysql:host=127.0.0.1;dbname=omkoi_xaiot2027;charset=utf8mb4`
   - `SMARTFARM_DB_USER`
   - `SMARTFARM_DB_PASSWORD`
3. สำหรับการทดสอบในเครื่อง XAMPP (`localhost` หรือ `127.0.0.1`) หากไม่ได้ตั้งค่า environment variables ระบบจะเชื่อมต่อไปยัง MySQL ท้องถิ่น (`omkoi_xaiot2027`, user `root`, รหัสผ่านว่าง) โดยอัตโนมัติ
4. เปิด `pages/smartfarm_control.php`, `pages/evaluation.php`, `pages/quiz.php`, และ `pages/diagnostics.php` เพื่อทดสอบการทำงานและบันทึกข้อมูลลงฐานข้อมูล

## โมดูล Smart Farm แบบแยกอิสระ (`smartfarm/`)

โฟลเดอร์ `smartfarm/` เป็นเว็บแอปพลิเคชันแสดงผลและจัดการระบบ Smart Farm ของโรงเรียนอมก๋อยวิทยาคมที่แยกโค้ดออกจากเว็บอบรมอย่างสมบูรณ์ (เชื่อมโยงเฉพาะ URL สามารถย้ายไปโฟลเดอร์หรือโดเมนอื่นได้ทันที)

- `smartfarm/index.php` หน้าจอแสดงผลและติดตามข้อมูลฟาร์ม (Public Cockpit: ค่าเซนเซอร์แบบไดนามิก, การ์ด VPD 4 ระดับ, กราฟแนวโน้ม, โหมด Kiosk เต็มจอ, Dark/Light mode, ส่งออก CSV)
- `smartfarm/admin.php` ระบบหลังบ้านผู้ดูแล (Login + CSRF, จัดการ Devices CRUD + API Key, เพิ่ม/แก้ไข/ลบ/สอบเทียบ Sensors CRUD, จัดการ Relays/Switches CRUD + Auto/Timer, ทดสอบส่งค่า ESP32 + สร้างโค้ดเฟิร์มแวร์, เปลี่ยนรหัสผ่าน และดูประวัติการทำงาน)
- `smartfarm/api/public.php` API สาธารณะ (`state`, `ingest`, `export_csv`)
- `smartfarm/api/admin.php` API หลังบ้าน (`me`, `login`, `logout`, `change_password`, `device_*`, `sensor_*`, `switch_*`)
- `smartfarm/database/schema.sql` สคีมาฐานข้อมูลแบบแยกอิสระ (พร้อม Auto-Bootstrap และ Migration อัตโนมัติใน `smartfarm/includes/config.php`)
- บัญชีผู้ดูแลเริ่มต้นสำหรับทดสอบในเครื่อง: `admin` / `Omkoi2027!` (สามารถกำหนดทับผ่าน environment variable `SMARTFARM_ADMIN_PASS`)

## API ระบบควบคุมฟาร์มจริงเดิม (`api/smartfarm.php`)

- `GET api/smartfarm.php?action=state&device=OMKOI-GH01` ดึงข้อมูลอุปกรณ์ ค่าเซนเซอร์ล่าสุด ย้อนหลัง 24 ค่า สถานะสวิตช์ 4 ช่อง และประวัติการทำงาน 15 รายการล่าสุด
- `POST api/smartfarm.php?action=toggle` สลับสถานะเปิด-ปิดรีเลย์ด้วยตนเอง (ต้องมี CSRF token)
- `POST api/smartfarm.php?action=save_rule` บันทึกโหมด `manual` / `auto` / `timer` และเกณฑ์ Min/Max หรือช่วงเวลา (ต้องมี CSRF token)
- `POST api/smartfarm.php?action=ingest` รับค่าเซนเซอร์จากบอร์ด ESP32 (ยืนยันตัวตนด้วย `api_key`) หรือหน้าเว็บทดสอบ (ยืนยันด้วย `csrf_token`) พร้อมประมวลผลกฎ Auto/Timer และส่งสถานะ `relays` กลับ
- `GET api/smartfarm.php?action=export_csv&device=OMKOI-GH01` ส่งออกข้อมูลเซนเซอร์ย้อนหลัง 500 รายการเป็นไฟล์ CSV (UTF-8 BOM)

รหัสผ่านฐานข้อมูลสำหรับระบบจริงไม่ควรใส่ไว้ใน source code และแบบประเมินความพึงพอใจไม่เก็บชื่อหรือข้อมูลระบุตัวบุคคล

## หน้าบทเรียนและเครื่องมือ

- `pages/smartfarm_control.php` ศูนย์แสดงผลและควบคุมระบบ Smart Farm จริงของโรงเรียนอมก๋อยวิทยาคม (Live KPI, กราฟแนวโน้ม, สวิตช์รีเลย์ 4 ช่อง Manual/Auto/Timer, โหมด Kiosk เต็มจอ, ทดสอบ ESP32 Ingest และดาวน์โหลด CSV)
- `pages/assembly.php` คู่มือเตรียมและจัดกิจกรรมทั้ง 4 ฐานปฏิบัติการ
- `pages/diagnostics.php` ศูนย์ตรวจทดสอบระบบเดิม HandySense (NECTEC) พร้อมภาพถ่ายภาคสนาม ตารางอุปกรณ์ 12 รายการ แนวทางแก้ปัญหา และแบบบันทึกผลตรวจลง `workshop_diagnostics`
- `pages/coding.php` ตัวจำลองการควบคุมและโค้ด GLOBE xAIoT (อุณหภูมิ ความชื้นอากาศ ความชื้นดิน แสง และคำแนะนำ AI)
- `pages/project.php` ใบงานออกแบบโครงงานสำหรับกรอกและพิมพ์ในเบราว์เซอร์
- `pages/quiz.php` แบบทดสอบก่อน-หลังเรียน (Pre-test / Post-test) ครอบคลุม 4 ฐาน พร้อมเฉลยและบันทึกผลลง `workshop_quiz_results`
- `pages/ai_assistant.php` ค้นคำตอบจากคลัง FAQ ฝั่งเบราว์เซอร์
- `pages/evaluation.php` แบบประเมินความพึงพอใจกิจกรรมแบบ 5 หัวใจ (โหลดคำถามไดนามิกจาก `eval_questions` และบันทึกลง `activity_evaluations` + `eval_answers`)
- `pages/evaluation_admin.php` ระบบหลังบ้านจัดการคำถามแบบประเมิน (CRUD ผ่าน `api/evaluation_admin.php`), ดูสรุปคะแนนหัวใจ (`x̄ ± SD`) และส่งออก CSV
- `pages/certificate.php` ตัวอย่างเกียรติบัตรที่ใส่ชื่อและพิมพ์ได้ โดยมีลายน้ำ DRAFT

หน้าผู้ช่วยและตัวจำลองเป็นต้นแบบฝั่งเบราว์เซอร์ ไม่ใช่ AI ที่สร้างคำตอบหรือระบบเชื่อมต่ออุปกรณ์จริง ส่วนเกียรติบัตรยังไม่ใช่เอกสารทางการ ต้องเพิ่มวันจัดกิจกรรม ข้อมูลผู้ลงนาม และการอนุมัติจากผู้จัดก่อนใช้งานจริง ไม่มีภาพกิจกรรมในไฟล์โครงการ จึงยังไม่สร้างแกลเลอรีจากภาพที่ไม่มีแหล่งที่มา

หน้าแดชบอร์ดปัจจุบันแสดงข้อมูลตัวอย่าง และสวิตช์รดน้ำเป็นตัวจำลอง ไม่ได้เชื่อมต่อเซนเซอร์หรือสั่งงานปั๊มจริง

## ข้อมูลโรงเรียนและเครดิตภาพ

ข้อมูลที่อยู่ โทรศัพท์ อีเมล และสังกัดตรวจสอบจาก [เว็บไซต์ทางการโรงเรียนอมก๋อยวิทยาคม](https://omkoi.ac.th/) เมื่อ 12 ธันวาคม 2569 ภาพแบนเนอร์ที่มีตราสัญลักษณ์และภาพอาคารจาก [เว็บไซต์โรงเรียน](https://omkoi.ac.th/wp-content/uploads/2026/05/ChatGPT-Image-29-%E0%B8%9E.%E0%B8%84.-2569-11_06_13.png) จัดเก็บใน `assets/images/omkoi-school-banner.jpg` และระบุที่มาไว้ใต้ภาพบนหน้าแรก
