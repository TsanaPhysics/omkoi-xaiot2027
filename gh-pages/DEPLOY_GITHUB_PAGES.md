# คู่มือติดตั้งเว็บอบรมบน GitHub Pages + Google Sheets (Hybrid Mode)

โฟลเดอร์ `gh-pages/` เป็นเวอร์ชัน **Static HTML/CSS/JS 100%** ของเว็บอบรม **GLOBE xAIoT โรงเรียนอมก๋อยวิทยาคม** ที่สามารถอัปโหลดขึ้น **GitHub Pages** ได้ฟรีทันที โดยใช้ **Google Sheets + Google Apps Script** เป็นฐานข้อมูลรับแบบประเมิน 5 หัวใจ, ผลทดสอบก่อน-หลังเรียน, และบันทึกตรวจระบบเดิม พร้อมเชื่อมลิงก์ไปยังระบบควบคุมฟาร์มจริง (`smartfarm/`) บนเซิร์ฟเวอร์มหาวิทยาลัย (`org02.rbru.ac.th`)

---

## ขั้นตอนที่ 1 สร้าง Google Sheet และติดตั้ง Google Apps Script (`Code.gs`)

1. เปิด [Google Sheets](https://sheets.google.com) และสร้างสเปรดชีตใหม่ เช่น `Omkoi_GLOBE_xAIoT_2027_DB`
2. ไปที่เมนู **Extensions (ส่วนขยาย) → Apps Script**
3. ลบโค้ดตัวอย่างใน `Code.gs` แล้วคัดลอกโค้ดทั้งหมดจากไฟล์ [`google-apps-script/Code.gs`](google-apps-script/Code.gs) มาวางแล้วกดบันทึก (`Cmd+S` / `Ctrl+S`)
4. **(แนะนำเพื่อความปลอดภัย)** ตั้งค่ารหัส PIN สำหรับหน้าจัดการคำถามแบบประเมิน:
   - ไปที่เมนูรูปเฟือง **Project Settings (การตั้งค่าโครงการ)** → เลื่อนลงไปที่ **Script Properties**
   - กด **Add script property** ใส่ Property = `ADMIN_PIN` และ Value = รหัสที่ต้องการ (หากไม่ตั้งค่า ระบบจะใช้ค่าเริ่มต้น `Omkoi2027!`)
5. กดปุ่ม **Deploy → New deployment**
   - เลือกประเภท **Web app**
   - **Execute as**: `Me` (บัญชีของคุณ)
   - **Who has access**: `Anyone` (ทุกคน)
   - กด **Deploy** และกดอนุญาตสิทธิ์ (Authorize access)
6. คัดลอก **Web App URL** (ลงท้ายด้วย `/exec`) เก็บไว้
   - ทดสอบเปิด `YOUR_WEB_APP_URL?action=ping` ในเบราว์เซอร์ ควรเห็น `{"ok":true,"service":"omkoi-xaiot2027-gas",...}`
   - เมื่อมีการเรียกใช้งานครั้งแรก สคริปต์จะสร้างชีตทั้ง 6 ชีตให้อัตโนมัติ (`eval_questions`, `evaluations`, `eval_answers`, `quiz_results`, `diagnostics`, `smartfarm_backup`) พร้อมคำถามประเมินเริ่มต้น 5 ข้อ

---

## ขั้นตอนที่ 2 ตั้งค่า URL ใน `gh-pages/assets/js/config.js`

เปิดไฟล์ `gh-pages/assets/js/config.js` แล้วกรอก URL ของคุณ:

```javascript
window.OMKOI_CONFIG = {
  APPS_SCRIPT_URL: "https://script.google.com/macros/s/YOUR_DEPLOYMENT_ID/exec",
  SMARTFARM_URL: "https://org02.rbru.ac.th/public/omkoi-xaiot2027/smartfarm/index.php",
  SMARTFARM_ADMIN_URL: "https://org02.rbru.ac.th/public/omkoi-xaiot2027/smartfarm/admin.php"
};
```

> **หมายเหตุ:** หากยังเว้น `APPS_SCRIPT_URL: ""` ไว้ หน้าเว็บยังคงเปิดดูและทดลองใช้งานทุกหน้าได้ในโหมดสาธิต (Demo Mode) โดยไม่เกิดข้อผิดพลาด

---

## ขั้นตอนที่ 3 เผยแพร่ขึ้น GitHub Pages

1. สร้าง Repository ใหม่บน GitHub (เช่น `omkoi-xaiot2027`)
2. อัปโหลดไฟล์ทั้งหมด**ภายในโฟลเดอร์ `gh-pages/`** ขึ้นไปยัง branch `main` (ตรวจให้แน่ใจว่ามีไฟล์ `index.html` และ `.nojekyll` อยู่ที่ root ของ branch)
3. ไปที่ **Settings → Pages**
   - **Source**: `Deploy from a branch`
   - **Branch**: `main` / `/ (root)` → กด **Save**
4. รอประมาณ 1–2 นาที เว็บไซต์จะพร้อมใช้งานที่ `https://<username>.github.io/omkoi-xaiot2027/`

---

## ขั้นตอนที่ 4 การใช้งานแบบ Hybrid Mode (GitHub Pages + `org02.rbru.ac.th`)

| ส่วนงาน | โฮสต์ที่แนะนำ | ฐานข้อมูล |
|---|---|---|
| **เว็บอบรม 4 ฐาน, แบบประเมิน 5 หัวใจ, Quiz, คู่มือ HandySense** | **GitHub Pages** (`gh-pages/`) | **Google Sheets** (`Code.gs`) |
| **ระบบ Smart Farm Display & Control + Admin CRUD + ESP32/LoRaWAN** | **`org02.rbru.ac.th`** (`smartfarm/`) | **MySQL** (`omkoi_xaiot2027`) |

### เชื่อมต่อสำรองแจ้งเตือนจาก Smart Farm (`org02.rbru.ac.th`) ลง Google Sheets อัตโนมัติ (ไม่บังคับ)
1. เข้าสู่หน้าหลังบ้าน `smartfarm/admin.php` → แท็บ **การแจ้งเตือน & Watchdog**
2. เปิดใช้งาน **Webhook URL** แล้วใส่ URL ของ Google Apps Script Web App พร้อมพารามิเตอร์หรือส่ง Payload ที่มี `"action": "smartfarm_webhook"`
3. ทุกครั้งที่ระบบ Smart Farm ส่งแจ้งเตือนวิกฤต (Offline Watchdog, Sensor Fault, VPD Critical, Coffee Leaf Rust) จะถูกบันทึกสำรองลงชีต `smartfarm_backup` ใน Google Sheets อัตโนมัติ
