<?php
$isHomePage = false;
$pageTitle = 'บทเรียนตรรกะควบคุม GLOBE xAIoT | โรงเรียนอมก๋อยวิทยาคม';
$pageStylesheet = '../assets/css/learning.css';
require __DIR__ . '/../includes/layout/header.php';
?>

<main class="learning-page">
  <section class="learning-hero">
    <span class="kicker">Station 3 &amp; 4 · GLOBE xAIoT Control &amp; Code Simulator</span>
    <h1>จากข้อมูลเซนเซอร์<br />สู่ตรรกะควบคุมและ AI</h1>
    <p>ทดลองปรับค่าเซนเซอร์ทั้ง 4 ตัว (อุณหภูมิ ความชื้นอากาศ ความชื้นดิน และแสง) พร้อมเกณฑ์ควบคุม เพื่อสังเกตการทำงานของโค้ด ESP32 / Python และคำแนะนำเชิงวิเคราะห์แบบเรียลไทม์</p>
  </section>

  <section class="lesson-content">
    <div class="lesson-copy">
      <div class="code-header">
        <div>
          <span class="lesson-label">LIVE CODE LOGIC</span>
          <h2>ตรรกะควบคุมและ Edge AI</h2>
        </div>
        <div class="code-tabs" role="tablist" aria-label="เลือกภาษาโค้ด">
          <button class="code-tab is-active" type="button" role="tab" aria-selected="true" data-code-lang="esp32">ESP32 (C++)</button>
          <button class="code-tab" type="button" role="tab" aria-selected="false" data-code-lang="python">Edge AI (Python)</button>
        </div>
      </div>
      <p>โค้ดด้านล่างอัปเดตตามค่าเซนเซอร์และเกณฑ์ที่คุณปรับทางขวา เพื่อจำลองการตัดสินใจของระบบสมาร์ทฟาร์มในฐานที่ 3 และฐานที่ 4 (ไม่ได้สั่งงานอุปกรณ์จริง)</p>
      <pre><code id="code-preview"></code></pre>
      <div class="actuator-grid" aria-label="สถานะอุปกรณ์จำลอง">
        <div id="actuator-pump" class="actuator-pill">ปั๊มน้ำ: ปิด (OFF)</div>
        <div id="actuator-fan" class="actuator-pill">พัดลม/พ่นหมอก: ปิด (OFF)</div>
        <div id="actuator-alert" class="actuator-pill actuator-wide">สถานะสิ่งแวดล้อม: ปกติ</div>
      </div>
    </div>

    <div class="lesson-simulator">
      <div class="simulator-heading">
        <span class="live-badge"><i></i> MULTI-SENSOR SIMULATION</span>
        <h2>ทดลองปรับค่าเซนเซอร์และเกณฑ์</h2>
      </div>

      <div class="sim-presets" aria-label="สถานการณ์จำลองสภาพอากาศอมก๋อย">
        <button type="button" data-sim-preset="morning">เช้าอมก๋อย (เย็น/ชื้น)</button>
        <button type="button" data-sim-preset="noon">แดดจัดเที่ยง (ร้อน/ดินแห้ง)</button>
        <button type="button" data-sim-preset="rain">ฝนตก (ความชื้นสูง)</button>
      </div>

      <div class="slider-group">
        <label for="temp-input">อุณหภูมิอากาศ (DHT22/SHT31) <output id="temp-output" for="temp-input">26°C</output></label>
        <input id="temp-input" type="range" min="10" max="45" value="26" />

        <label for="humidity-input">ความชื้นสัมพัทธ์อากาศ (%RH) <output id="humidity-output" for="humidity-input">65%</output></label>
        <input id="humidity-input" type="range" min="20" max="100" value="65" />

        <label for="soil-input">ความชื้นดิน (Soil Sensor) <output id="soil-output" for="soil-input">45%</output></label>
        <input id="soil-input" type="range" min="0" max="100" value="45" />

        <label for="light-input">ความเข้มแสง (BH1750) <output id="light-output" for="light-input">32 klux</output></label>
        <input id="light-input" type="range" min="0" max="80" value="32" />
      </div>

      <div class="threshold-box">
        <span class="lesson-label">เกณฑ์ตัดสินใจ (THRESHOLDS)</span>
        <label for="threshold-input">เกณฑ์ความชื้นดินขั้นต่ำ (เปิดปั๊มน้ำ) <output id="threshold-output" for="threshold-input">40%</output></label>
        <input id="threshold-input" type="range" min="10" max="80" value="40" />

        <label for="temp-threshold-input">เกณฑ์อุณหภูมิสูงสุด (เปิดพัดลม/พ่นหมอก) <output id="temp-threshold-output" for="temp-threshold-input">32°C</output></label>
        <input id="temp-threshold-input" type="range" min="24" max="40" value="32" />
      </div>

      <div id="recommendation" class="recommendation" role="status" aria-live="polite">
        <strong>สภาพแวดล้อมอยู่ในช่วงเหมาะสมต่อการเจริญเติบโต</strong>
        <span>ระบบจำลองเปรียบเทียบค่าเซนเซอร์ทั้ง 4 ตัวกับเกณฑ์ที่ตั้งไว้</span>
      </div>
      <p class="simulation-note">หมายเหตุ: เครื่องมือนี้ใช้เพื่อการเรียนรู้ตรรกะควบคุมและ AIoT เท่านั้น ไม่ได้เชื่อมต่อปั๊มน้ำหรือพัดลมจริง</p>
    </div>
  </section>

  <section class="lesson-questions">
    <span class="kicker">ชวนคิด · ฐานที่ 3 &amp; 4</span>
    <h2>อภิปรายหลังทดลอง</h2>
    <ol>
      <li>หากตั้งเกณฑ์ความชื้นดินสูงเกินไปหรือต่ำเกินไป จะส่งผลต่อการใช้น้ำและรากพืชอย่างไร?</li>
      <li>ทำไมระบบ GLOBE xAIoT จึงต้องพิจารณาอุณหภูมิและความชื้นอากาศร่วมกับความชื้นดินก่อนสั่งรดน้ำหรือพ่นหมอก?</li>
      <li>เราจะตรวจสอบได้อย่างไรว่าข้อมูลจากเซนเซอร์มีความน่าเชื่อถือและไม่คลาดเคลื่อนก่อนนำไปฝึกโมเดล AI?</li>
    </ol>
    <div class="lesson-nav-actions">
      <a class="button button-primary" href="quiz.php">ทำแบบทดสอบก่อน–หลังเรียน <span>→</span></a>
      <a class="button button-ghost" href="../index.php#stations">กลับไปยังฐานกิจกรรม</a>
    </div>
  </section>
</main>

<script src="../assets/js/learning.js" defer></script>
<?php require __DIR__ . '/../includes/layout/footer.php'; ?>
