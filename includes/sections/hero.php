<section class="hero">
  <div class="hero-copy">
    <div class="eyebrow"><span></span> โรงเรียนอมก๋อยวิทยาคม · 31 มกราคม 2570</div>
    <h1><span class="hero-kicker-line">โครงการอัจฉริยะเกษตรประณีตในโรงเรียน</span><span class="hero-main-line">GLOBE LEQs xAIoT · STI</span></h1>
    <p class="hero-workshop-title">อบรมเชิงปฏิบัติการการประยุกต์ใช้อินเทอร์เน็ตของสรรพสิ่งและปัญญาประดิษฐ์ ในสมาร์ทฟาร์ม เชื่อมโยงการตรวจวัดสิ่งแวดล้อมภายใต้การเปลี่ยนแปลงสภาพภูมิอากาศ โครงการอัจฉริยะเกษตรประณีตในโรงเรียน</p>
    <ul class="hero-meta-list" aria-label="รายละเอียดวัน เวลา และสถานที่จัดอบรม">
      <li>
        <span class="hero-meta-badge">วันที่</span>
        <span>31 มกราคม พ.ศ. 2570</span>
      </li>
      <li>
        <span class="hero-meta-badge">สถานที่</span>
        <span>ห้องศูนย์นวัตกรรมและเทคโนโลยีเพื่อการศึกษา โรงเรียนอมก๋อยวิทยาคม</span>
      </li>
      <li>
        <span class="hero-meta-badge">จัดโดย</span>
        <span>หน่วยบริการวิเคราะห์คุณภาพสิ่งแวดล้อมเพื่อท้องถิ่น (LEQS)<br>คณะวิทยาศาสตร์และเทคโนโลยี มหาวิทยาลัยราชภัฏรำไพพรรณี</span>
      </li>
    </ul>
    <div class="hero-actions">
      <a class="button button-primary" href="#stations">เริ่มกิจกรรม <svg viewBox="0 0 24 24" aria-hidden="true">
          <path d="m9 18 6-6-6-6" />
        </svg></a>
      <a class="button button-ghost" href="pages/assembly.php">ดูคู่มือจัดกิจกรรม</a>
    </div>
  </div>
  <div class="hero-visual" aria-label="สไลด์จำลอง 3 มิติ 4 ฐานปฏิบัติการ และแดชบอร์ดสมาร์ทฟาร์มโรงเรียนอมก๋อยวิทยาคม">
    <div class="orbit orbit-one"></div>
    <div class="orbit orbit-two"></div>

    <div id="hero-sim-stage" class="hero-sim-stage">
      <div class="sim-topbar">
        <span id="sim-slide-badge" class="sim-badge">ภาพรวม · GLOBE xAIoT</span>
        <div class="sim-nav-btns">
          <button type="button" class="sim-mini-btn" data-sim-autoplay>⏸ อัตโนมัติ</button>
          <button type="button" class="sim-arrow-btn" data-sim-prev aria-label="สไลด์ก่อนหน้า">‹</button>
          <button type="button" class="sim-arrow-btn" data-sim-next aria-label="สไลด์ถัดไป">›</button>
        </div>
      </div>

      <div class="sim-tabs" role="tablist" aria-label="เลือกสไลด์ภาพรวมและจำลอง 3 มิติ">
        <button type="button" role="tab" class="sim-tab is-active" data-sim-slide="0" aria-selected="true">ภาพรวม</button>
        <button type="button" role="tab" class="sim-tab" data-sim-slide="1" aria-selected="false">ฐาน 1</button>
        <button type="button" role="tab" class="sim-tab" data-sim-slide="2" aria-selected="false">ฐาน 2</button>
        <button type="button" role="tab" class="sim-tab" data-sim-slide="3" aria-selected="false">ฐาน 3</button>
        <button type="button" role="tab" class="sim-tab" data-sim-slide="4" aria-selected="false">ฐาน 4</button>
        <button type="button" role="tab" class="sim-tab sim-tab-live" data-sim-slide="5" aria-selected="false">● ฟาร์มสด</button>
      </div>

      <div class="sim-viewport">
        <div id="hero-original-scene" class="hero-original-scene">
          <div class="orig-status"><span class="status-dot"></span>ระบบกำลังทำงาน</div>
          <div class="orig-chips">
            <span class="orig-chip">ดิน <strong>เหมาะสม</strong></span>
            <span class="orig-chip">AI <strong>กำลังวิเคราะห์</strong></span>
          </div>
          <div class="field-scene orig-field-scene">
            <div class="sun"></div>
            <div class="cloud cloud-one"></div>
            <div class="cloud cloud-two"></div>
            <div class="hill hill-back"></div>
            <div class="hill hill-front"></div>
            <div class="plant-row row-one"></div>
            <div class="plant-row row-two"></div>
          </div>
          <div class="orig-sensor-grid">
            <article><span class="sensor-icon">T</span><div><small>อุณหภูมิ</small><strong>28°C</strong></div></article>
            <article><span class="sensor-icon">H</span><div><small>ความชื้น</small><strong>64%</strong></div></article>
            <article><span class="sensor-icon">S</span><div><small>ความชื้นดิน</small><strong>72%</strong></div></article>
          </div>
        </div>
        <canvas id="hero-3d-canvas" aria-label="พื้นที่จำลอง 3 มิติ ลากเพื่อหมุนมุมมองได้" style="display:none;"></canvas>
        <div id="hero-live-dash" class="hero-live-dash" hidden></div>
        <span id="sim-drag-hint" class="sim-drag-hint" hidden>🖱 ลากหมุนมุมมอง 3D</span>
      </div>

      <div class="sim-info">
        <h3 id="sim-slide-title">ภาพรวมฟาร์มอัจฉริยะ GLOBE LEQs xAIoT</h3>
        <p id="sim-slide-desc">เชื่อมโยงเซนเซอร์โรงเรือน การตรวจวัดสิ่งแวดล้อม GLOBE และปัญญาประดิษฐ์สำหรับโรงเรียนอมก๋อยวิทยาคม</p>
        <div id="sim-slide-controls" class="sim-controls"></div>
        <div id="sim-slide-hud" class="sim-hud"></div>
        <a id="sim-slide-link" class="sim-detail-link" href="#stations">สำรวจทั้ง 4 ฐานปฏิบัติการ →</a>
      </div>
    </div>
  </div>
</section>
<script src="assets/js/hero-3d-sim.js" defer></script>