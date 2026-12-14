<?php
$isHomePage = false;
$pageTitle = 'ผู้ช่วยข้อมูลกิจกรรม | GLOBE xAIoT โรงเรียนอมก๋อยวิทยาคม';
$pageStylesheet = '../assets/css/assistant.css';
require __DIR__ . '/../includes/layout/header.php';
?>

<main class="assistant-page">
  <section class="assistant-intro">
    <span class="kicker">Activity help desk</span>
    <h1>ผู้ช่วยข้อมูลกิจกรรม</h1>
    <p>ค้นคำตอบเบื้องต้นเกี่ยวกับฐานเรียนรู้ แดชบอร์ด และการเตรียมกิจกรรม</p>
    <div class="assistant-transparency">รุ่นนี้ค้นจากคำถามที่เตรียมไว้ในเว็บไซต์ ไม่ได้เชื่อมต่อโมเดล AI หรือส่งคำถามออกไปภายนอก</div>
  </section>

  <section class="assistant-panel" aria-label="ถามตอบข้อมูลกิจกรรม">
    <div id="assistant-messages" class="assistant-messages" aria-live="polite">
      <article class="assistant-message assistant-answer">
        <strong>ผู้ช่วย</strong>
        <p>สวัสดีครับ ลองเลือกคำถามหรือพิมพ์คำที่ต้องการค้นหาได้เลย</p>
      </article>
    </div>
    <div class="quick-questions" aria-label="คำถามแนะนำ">
      <button type="button" data-question="กิจกรรมมีฐานอะไรบ้าง">มีกี่ฐานกิจกรรม?</button>
      <button type="button" data-question="วิทยากรประจำฐานมีใครบ้าง">วิทยากรมีใครบ้าง?</button>
      <button type="button" data-question="จัดวันไหน ที่ไหน">วันเวลาและสถานที่?</button>
      <button type="button" data-question="ใช้งาน HandySense อย่างไร">ใช้งาน HandySense?</button>
      <button type="button" data-question="ตรวจวาล์ว BV2012-32 และบอร์ด ESP32">ตรวจวาล์ว / ESP32</button>
      <button type="button" data-question="ความปลอดภัยไฟฟ้า AC 220V">ความปลอดภัย AC 220V</button>
      <button type="button" data-question="ติดต่อผู้ประสานงาน">ติดต่อผู้ประสานงาน</button>
    </div>
    <form id="assistant-form" class="assistant-form">
      <label class="sr-only" for="assistant-query">พิมพ์คำถาม</label>
      <input id="assistant-query" name="query" type="search" maxlength="200" placeholder="พิมพ์คำถามเกี่ยวกับกิจกรรม..." autocomplete="off" required />
      <button type="submit">ค้นคำตอบ <span>→</span></button>
    </form>
  </section>
</main>

<script src="../assets/js/assistant.js" defer></script>
<?php require __DIR__ . '/../includes/layout/footer.php'; ?>
