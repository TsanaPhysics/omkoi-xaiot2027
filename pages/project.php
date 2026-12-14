<?php
$isHomePage = false;
$pageTitle = 'ใบงานออกแบบโครงงาน | GLOBE xAIoT โรงเรียนอมก๋อยวิทยาคม';
$pageStylesheet = '../assets/css/learning.css';
require __DIR__ . '/../includes/layout/header.php';
?>

<main class="learning-page project-page">
  <section class="learning-hero">
    <span class="kicker">Lesson 03 · ออกแบบ</span>
    <h1>ใบงานออกแบบ<br />โครงงาน Smart Farm</h1>
    <p>ใช้ใบงานนี้วางแผนโจทย์และการทดลองของกลุ่ม ข้อมูลที่กรอกจะอยู่ในหน้านี้เท่านั้น และสามารถพิมพ์หรือบันทึกเป็น PDF ได้</p>
  </section>

  <section class="project-sheet" id="project-sheet" aria-label="ใบงานออกแบบโครงงาน">
    <div class="sheet-heading"><span>GLOBE xAIoT · OMKOI SMART FARM · 31 มกราคม 2570</span><h2>แผนงานของกลุ่ม</h2></div>
    <div class="sheet-row">
      <label>ชื่อกลุ่ม <input type="text" name="team" maxlength="80" placeholder="กรอกชื่อกลุ่ม" /></label>
      <label>สมาชิก <input type="text" name="members" maxlength="160" placeholder="กรอกชื่อสมาชิก" /></label>
    </div>
    <label>1. ปัญหาหรือความต้องการที่ต้องการแก้ไข
      <textarea name="problem" rows="3" maxlength="500" placeholder="อธิบายปัญหาที่พบในแปลงหรือโรงเรือน"></textarea>
    </label>
    <label>2. สมมติฐานหรือแนวคิดของกลุ่ม
      <textarea name="hypothesis" rows="3" maxlength="500" placeholder="คิดว่าการเปลี่ยนตัวแปรใดจะช่วยได้ เพราะอะไร"></textarea>
    </label>
    <div class="sheet-row">
      <label>3. ข้อมูลหรือเซนเซอร์ที่ต้องใช้ <input type="text" name="sensors" maxlength="160" placeholder="เช่น อุณหภูมิ / ความชื้นดิน" /></label>
      <label>4. ผลที่คาดว่าจะเห็น <input type="text" name="result" maxlength="160" placeholder="ระบุผลที่สังเกตหรือวัดได้" /></label>
    </div>
    <label>5. วิธีทดสอบและบันทึกผล
      <textarea name="method" rows="4" maxlength="700" placeholder="เขียนขั้นตอนทดสอบ ตัวแปรที่ควบคุม และวิธีบันทึกข้อมูล"></textarea>
    </label>
    <label>6. ข้อควรระวังหรือข้อจำกัด
      <textarea name="safety" rows="3" maxlength="500" placeholder="ระบุความปลอดภัย แหล่งคลาดเคลื่อน หรือข้อจำกัดของอุปกรณ์"></textarea>
    </label>
    <div class="sheet-actions">
      <p>แบบฟอร์มนี้ไม่ส่งข้อมูลไปยังเซิร์ฟเวอร์</p>
      <button class="button button-primary" id="print-guide" type="button">พิมพ์ / บันทึก PDF <span>↗</span></button>
    </div>
  </section>
</main>

<?php require __DIR__ . '/../includes/layout/footer.php'; ?>
