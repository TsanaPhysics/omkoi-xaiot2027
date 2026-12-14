<section id="dashboard" class="dashboard-section section">
  <div class="dashboard-copy">
    <span class="kicker">Realtime GLOBE xAIoT Simulator</span><h2>แดชบอร์ด AIoT</h2>
    <p>จำลองข้อมูลสิ่งแวดล้อมตามแนวทาง GLOBE ภายใต้สภาพอากาศอำเภออมก๋อย พร้อมสลับโหมดรดน้ำอัตโนมัติ (Auto) หรือสั่งงานด้วยตนเอง (Manual)</p>
    <div class="dashboard-presets" role="group" aria-label="เลือกสถานการณ์จำลองสภาพอากาศอมก๋อย">
      <button type="button" class="preset-btn is-active" data-preset="morning">เช้าอากาศเย็น</button>
      <button type="button" class="preset-btn" data-preset="noon">แดดจัดดินแห้ง</button>
      <button type="button" class="preset-btn" data-preset="rain">ฝนตกความชื้นสูง</button>
    </div>
    <div class="irrigation-panel">
      <div><span>โหมดควบคุมอัตโนมัติ (Auto AIoT)</span><strong id="auto-mode-label">เปิดอัตโนมัติ</strong></div>
      <label class="switch"><input id="auto-mode-toggle" type="checkbox" checked /><span></span><span class="sr-only">สลับโหมดอัตโนมัติ</span></label>
    </div>
    <div class="irrigation-panel">
      <div><span>สถานะปั๊มรดน้ำในโรงเรือน</span><strong id="pump-status">ปิดอยู่</strong></div>
      <label class="switch"><input id="pump-toggle" type="checkbox" /><span></span><span class="sr-only">เปิดระบบรดน้ำ</span></label>
    </div>
    <p style="margin-top:20px;margin-bottom:0;opacity:1;">
      <a class="button button-light" href="smartfarm/index.php">เปิดระบบควบคุมฟาร์มจริง (Standalone Smart Farm) <span>→</span></a>
    </p>
  </div>
  <div class="dashboard">
    <div class="dashboard-top"><div><span class="live-badge"><i></i> SIMULATED LIVE</span><h3>โรงเรือนอัจฉริยะ — อมก๋อยวิทยาคม</h3></div><span id="clock">--:--:--</span></div>
    <div class="dashboard-metrics">
      <article><span>อุณหภูมิอากาศ</span><strong id="metric-temp">22.5°C</strong><small>GLOBE Air Temp</small></article>
      <article><span>ความชื้นสัมพัทธ์</span><strong id="metric-humidity">74.0%</strong><small>Air Humidity</small></article>
      <article><span>ความชื้นดิน</span><strong id="metric-soil">68.0%</strong><small class="trend-up">เหมาะสม</small></article>
      <article><span>ความเข้มแสง</span><strong id="metric-light">18,400 lx</strong><small>Solar Lux</small></article>
    </div>
    <div class="chart-card">
      <div class="chart-title"><div><span>แนวโน้มความชื้นดิน (จำลอง)</span><strong>ข้อมูลเซนเซอร์ต่อเนื่อง</strong></div><div class="chart-legend"><i></i> ความชื้นดิน (%)</div></div>
      <svg class="chart" viewBox="0 0 700 220" role="img" aria-label="กราฟความชื้นดินจำลอง">
        <g class="grid"><line x1="40" y1="30" x2="680" y2="30"/><line x1="40" y1="75" x2="680" y2="75"/><line x1="40" y1="120" x2="680" y2="120"/><line x1="40" y1="165" x2="680" y2="165"/></g>
        <path id="soil-chart-area" class="chart-area" d="M40 150 C90 140 115 145 150 126 S220 98 255 112 S320 150 355 132 S420 78 465 92 S530 136 565 118 S630 58 680 72 L680 190 L40 190Z"/>
        <path id="soil-chart-line" class="chart-line" d="M40 150 C90 140 115 145 150 126 S220 98 255 112 S320 150 355 132 S420 78 465 92 S530 136 565 118 S630 58 680 72"/>
        <g class="chart-labels"><text x="40" y="210">T-6</text><text x="150" y="210">T-5</text><text x="255" y="210">T-4</text><text x="355" y="210">T-3</text><text x="465" y="210">T-2</text><text x="565" y="210">T-1</text><text x="650" y="210">Now</text></g>
      </svg>
    </div>
  </div>
</section>
