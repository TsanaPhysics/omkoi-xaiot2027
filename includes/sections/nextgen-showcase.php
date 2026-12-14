<section id="nextgen-showcase" class="nextgen-showcase" aria-labelledby="ng-showcase-title">
  <div class="ng-shell">
    <div class="ng-hud-grid" aria-hidden="true"></div>

    <div class="ng-header">
      <div class="ng-title-block">
        <span class="ng-eyebrow">
          <span class="ng-pulse-dot" aria-hidden="true"></span>
          Next-Gen Agri-AI Ecosystem · AR/XR · Deep Learning · Live IoT
        </span>
        <h2 id="ng-showcase-title">
          ห้องปฏิบัติการอนาคต <span class="ng-grad-text">AR/XR 3D · AI Vision · Smart Farm</span>
        </h2>
        <p class="ng-subtitle">
          ยกระดับการเรียนรู้เกษตรแม่นยำด้วยเทคโนโลยีจำลองโรงเรือน 3 มิติแบบโต้ตอบด้วยท่าทางมือ การวิเคราะห์โรคใบพืชด้วย Deep Learning &amp; Edge TinyML และการเชื่อมโยงข้อมูลสภาพอากาศจริงจากโรงเรียนอมก๋อยวิทยาคม
        </p>
      </div>

      <div class="ng-hud-badge" aria-label="สถานะระบบปฏิบัติการอัจฉริยะ">
        <div class="ng-jarvis-core" aria-hidden="true">
          <span class="ng-ring-outer"></span>
          <span class="ng-ring-inner"></span>
          <span class="ng-core-dot"></span>
        </div>
        <div class="ng-hud-meta">
          <strong>xAIoT HUD · 3 LAB PORTALS</strong>
          <span>พร้อมใช้งานทั้งเดสก์ท็อปและมือถือ</span>
        </div>
      </div>
    </div>

    <div class="ng-portal-grid">
      <!-- Portal 1: AR / XR 3D Lab -->
      <a class="ng-portal-card ng-portal-ar" href="pages/ar_xr_lab.php">
        <div class="ng-portal-top">
          <span class="ng-portal-badge">AR / XR 3D · Hand-Gesture</span>
          <span class="ng-portal-index">01</span>
        </div>

        <div class="ng-portal-visual" aria-hidden="true">
          <svg viewBox="0 0 320 130" fill="none" xmlns="http://www.w3.org/2000/svg">
            <defs>
              <linearGradient id="ngArStroke" x1="40" y1="20" x2="280" y2="115" gradientUnits="userSpaceOnUse">
                <stop stop-color="#22d3ee" />
                <stop offset="1" stop-color="#34d399" />
              </linearGradient>
            </defs>
            <!-- Wireframe 3D Smart Greenhouse -->
            <path d="M58 98 L58 58 Q130 14 202 58 L202 98 Z" stroke="url(#ngArStroke)" stroke-width="2" fill="rgba(6,182,212,0.12)" />
            <path d="M88 98 L88 46 Q130 22 172 46 L172 98" stroke="#67e8f9" stroke-width="1.4" stroke-dasharray="4 3" />
            <path d="M58 98 L202 98 M58 76 L202 76 M130 33 L130 98" stroke="rgba(52,211,153,0.7)" stroke-width="1.3" />
            <!-- Mist & Plant Nodes -->
            <circle cx="96" cy="86" r="5" fill="#34d399" />
            <circle cx="130" cy="86" r="5" fill="#22d3ee" />
            <circle cx="164" cy="86" r="5" fill="#34d399" />
            <!-- Hand Gesture Target Ring -->
            <circle cx="246" cy="64" r="28" stroke="#22d3ee" stroke-width="1.5" stroke-dasharray="5 4" />
            <circle cx="246" cy="64" r="18" stroke="#34d399" stroke-width="1.5" />
            <path d="M238 68 V56 M244 68 V52 M250 68 V54 M256 68 V58 M236 68 C236 76 256 76 256 68" stroke="#e0f2fe" stroke-width="1.8" stroke-linecap="round" />
            <text x="16" y="24" fill="#67e8f9" font-size="10" font-family="Space Grotesk, sans-serif" font-weight="700">3D VPD SCENE</text>
            <text x="218" y="110" fill="#a7f3d0" font-size="9.5" font-family="Space Grotesk, sans-serif" font-weight="700">GESTURE AR</text>
          </svg>
        </div>

        <h3>AR / XR 3D Smart Greenhouse</h3>
        <p>
          สำรวจโรงเรือนอัจฉริยะ 3 มิติแบบเรียลไทม์ ทดลองควบคุมพ่นหมอก แสงสว่าง และการระบายอากาศผ่าน Hand-Gesture AR Simulation
        </p>

        <div class="ng-chip-row">
          <span class="ng-chip">Three.js 3D</span>
          <span class="ng-chip">Hand-Gesture AR</span>
          <span class="ng-chip">Microclimate Sim</span>
        </div>

        <div class="ng-portal-cta">
          <span>เปิดห้องแล็บ AR / XR 3D</span>
          <span aria-hidden="true">→</span>
        </div>
      </a>

      <!-- Portal 2: AI Deep Learning Vision & Edge TinyML -->
      <a class="ng-portal-card ng-portal-ai" href="pages/ai_deep_learning.php">
        <div class="ng-portal-top">
          <span class="ng-portal-badge">AI Deep Learning · TinyML</span>
          <span class="ng-portal-index">02</span>
        </div>

        <div class="ng-portal-visual" aria-hidden="true">
          <div class="ng-scan-beam"></div>
          <svg viewBox="0 0 320 130" fill="none" xmlns="http://www.w3.org/2000/svg">
            <defs>
              <linearGradient id="ngAiStroke" x1="30" y1="20" x2="290" y2="110" gradientUnits="userSpaceOnUse">
                <stop stop-color="#c084fc" />
                <stop offset="1" stop-color="#22d3ee" />
              </linearGradient>
            </defs>
            <!-- Leaf Vision Scanner Box -->
            <rect x="28" y="24" width="96" height="82" rx="12" stroke="#c084fc" stroke-width="1.5" stroke-dasharray="6 4" fill="rgba(139,92,246,0.12)" />
            <path d="M76 92 C54 84 48 54 78 36 C104 52 98 84 76 92 Z" fill="rgba(52,211,153,0.34)" stroke="#34d399" stroke-width="2" />
            <path d="M76 92 L77 45 M76 74 L65 65 M77 62 L88 55" stroke="#a7f3d0" stroke-width="1.5" stroke-linecap="round" />
            <!-- Neural Network MLP Layers -->
            <g stroke="url(#ngAiStroke)" stroke-width="1.2" opacity="0.72">
              <line x1="162" y1="36" x2="216" y2="28" />
              <line x1="162" y1="36" x2="216" y2="64" />
              <line x1="162" y1="64" x2="216" y2="28" />
              <line x1="162" y1="64" x2="216" y2="64" />
              <line x1="162" y1="64" x2="216" y2="100" />
              <line x1="162" y1="92" x2="216" y2="64" />
              <line x1="162" y1="92" x2="216" y2="100" />
              <line x1="216" y1="28" x2="274" y2="48" />
              <line x1="216" y1="64" x2="274" y2="48" />
              <line x1="216" y1="64" x2="274" y2="82" />
              <line x1="216" y1="100" x2="274" y2="82" />
            </g>
            <circle cx="162" cy="36" r="6" fill="#22d3ee" />
            <circle cx="162" cy="64" r="6" fill="#22d3ee" />
            <circle cx="162" cy="92" r="6" fill="#22d3ee" />
            <circle cx="216" cy="28" r="6.5" fill="#c084fc" />
            <circle cx="216" cy="64" r="6.5" fill="#a855f7" />
            <circle cx="216" cy="100" r="6.5" fill="#c084fc" />
            <circle cx="274" cy="48" r="7.5" fill="#34d399" />
            <circle cx="274" cy="82" r="7.5" fill="#f472b6" />
            <text x="150" y="118" fill="#e9d5ff" font-size="9.5" font-family="Space Grotesk, sans-serif" font-weight="700">CNN VISION + TINYML MLP</text>
          </svg>
        </div>

        <h3>AI Leaf Vision &amp; Edge TinyML</h3>
        <p>
          ห้องแล็บจำแนกสุขภาพใบพืชด้วย Deep Learning Vision พร้อมทดลองเทรนโครงข่ายประสาทเทียม TinyML MLP บนเบราว์เซอร์
        </p>

        <div class="ng-chip-row">
          <span class="ng-chip">Leaf Vision CNN</span>
          <span class="ng-chip">Edge TinyML MLP</span>
          <span class="ng-chip">Explainable xAI</span>
        </div>

        <div class="ng-portal-cta">
          <span>เข้าสู่แล็บ AI Deep Learning</span>
          <span aria-hidden="true">→</span>
        </div>
      </a>

      <!-- Portal 3: Omkoi-STI Live Telemetry & VPD Control Cockpit -->
      <a class="ng-portal-card ng-portal-farm" href="smartfarm/index.php">
        <div class="ng-portal-top">
          <span class="ng-portal-badge">Live Telemetry · VPD Cockpit</span>
          <span class="ng-portal-index">03</span>
        </div>

        <div class="ng-portal-visual" aria-hidden="true">
          <svg viewBox="0 0 320 130" fill="none" xmlns="http://www.w3.org/2000/svg">
            <defs>
              <linearGradient id="ngFarmLine" x1="20" y1="95" x2="220" y2="35" gradientUnits="userSpaceOnUse">
                <stop stop-color="#f59e0b" />
                <stop offset="0.55" stop-color="#34d399" />
                <stop offset="1" stop-color="#22d3ee" />
              </linearGradient>
              <linearGradient id="ngFarmArea" x1="0" y1="30" x2="0" y2="112" gradientUnits="userSpaceOnUse">
                <stop stop-color="#34d399" stop-opacity="0.34" />
                <stop offset="1" stop-color="#34d399" stop-opacity="0" />
              </linearGradient>
            </defs>
            <!-- Telemetry Graph -->
            <path d="M22 98 C52 84, 72 52, 102 64 C132 76, 152 38, 184 44 C202 47, 212 36, 224 32 L224 106 L22 106 Z" fill="url(#ngFarmArea)" />
            <path d="M22 98 C52 84, 72 52, 102 64 C132 76, 152 38, 184 44 C202 47, 212 36, 224 32" stroke="url(#ngFarmLine)" stroke-width="3" stroke-linecap="round" />
            <circle cx="102" cy="64" r="4.5" fill="#fbbf24" />
            <circle cx="184" cy="44" r="4.5" fill="#34d399" />
            <circle cx="224" cy="32" r="5" fill="#22d3ee" />
            <!-- VPD Gauge Arc -->
            <path d="M244 82 A28 28 0 1 1 298 82" stroke="rgba(255,255,255,0.16)" stroke-width="6" stroke-linecap="round" />
            <path d="M244 82 A28 28 0 0 1 288 46" stroke="#fbbf24" stroke-width="6" stroke-linecap="round" />
            <text x="271" y="72" text-anchor="middle" fill="#ffffff" font-size="12" font-family="Space Grotesk, sans-serif" font-weight="700">0.95</text>
            <text x="271" y="85" text-anchor="middle" fill="#fde68a" font-size="8.5" font-family="Space Grotesk, sans-serif" font-weight="700">VPD kPa</text>
            <text x="22" y="24" fill="#fde68a" font-size="10" font-family="Space Grotesk, sans-serif" font-weight="700">OMKOI-STI LIVE STREAM</text>
          </svg>
          <span class="ng-waveform"><i></i><i></i><i></i><i></i></span>
        </div>

        <h3>Omkoi-STI Live Telemetry Cockpit</h3>
        <p>
          ติดตามค่าเซนเซอร์สภาพอากาศ ความชื้นดิน ค่า VPD และการควบคุมระบบน้ำในโรงเรือนจริงของโรงเรียนอมก๋อยวิทยาคมแบบสด
        </p>

        <div class="ng-chip-row">
          <span class="ng-chip">Live IoT Feed</span>
          <span class="ng-chip">VPD Control</span>
          <span class="ng-chip">GLOBE Climate</span>
        </div>

        <div class="ng-portal-cta">
          <span>เปิดแดชบอร์ด Omkoi-STI</span>
          <span aria-hidden="true">↗</span>
        </div>
      </a>
    </div>
  </div>
</section>
