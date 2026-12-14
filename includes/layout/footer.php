<?php $base = ($isHomePage ?? false) ? '' : '../'; ?>
    <footer class="site-footer" aria-label="ส่วนท้ายเว็บไซต์">
      <div class="site-footer-inner">
        <div class="site-footer-grid">
          <!-- Column 1: Brand & Partnership -->
          <div class="footer-col">
            <a class="footer-brand-wrap" href="<?= $base ?>index.php">
              <img class="footer-logo-img" src="<?= $base ?>assets/images/leqs-xaiot-logo.svg" alt="LEQs xAIoT — Local Environmental Quality Service" />
            </a>
            <p class="footer-desc">
              ศูนย์การเรียนรู้และอบรมเชิงปฏิบัติการ <strong>GLOBE LEQs xAIoT</strong> ภายใต้โครงการอัจฉริยะเกษตรประณีตในโรงเรียน (Science Technology Innovation : STI)
              ความร่วมมือระหว่าง <strong>คณะวิทยาศาสตร์และเทคโนโลยี มหาวิทยาลัยราชภัฏรำไพพรรณี (LEQS)</strong> และ <strong>โรงเรียนอมก๋อยวิทยาคม จังหวัดเชียงใหม่</strong>
            </p>
            <div class="footer-partner-pills">
              <span>LEQS RBRU</span>
              <span>โรงเรียนอมก๋อยวิทยาคม</span>
              <span>GLOBE xAIoT</span>
            </div>
          </div>

          <!-- Column 2: เมนูหลัก & บทเรียน -->
          <div class="footer-col">
            <h3 class="footer-heading">เมนูหลักและบทเรียน</h3>
            <ul class="footer-link-list">
              <li><a href="<?= $base ?>index.php">หน้าหลักโครงการ</a></li>
              <li><a href="<?= $base ?>smartfarm/index.php">Omkoi-STI (Smart Farm สด) ↗</a></li>
              <li><a href="<?= $base ?>pages/materials.php">คลังเอกสารคู่มือ PDF</a></li>
              <li><a href="<?= $base ?>pages/assembly.php">คู่มือจัดฐานปฏิบัติการ 4 ฐาน</a></li>
              <li><a href="<?= $base ?>pages/coding.php">จำลองโค้ดและตรรกะ AIoT</a></li>
              <li><a href="<?= $base ?>pages/diagnostics.php">ตรวจระบบเดิม HandySense</a></li>
              <li><a href="<?= $base ?>pages/project.php">ใบงานออกแบบโครงงาน</a></li>
              <li><a href="<?= $base ?>pages/ai_assistant.php">ผู้ช่วยตอบคำถาม (FAQ)</a></li>
            </ul>
          </div>

          <!-- Column 3: ระบบประเมิน ติดต่อ & ผู้ดูแลระบบ -->
          <div class="footer-col">
            <h3 class="footer-heading">ระบบประเมินและข้อมูลติดต่อ</h3>
            <ul class="footer-link-list">
              <li><a href="<?= $base ?>pages/participants.php">ประกาศรายชื่อ · ยืนยัน PIN · ลงทะเบียน</a></li>
              <li><a href="<?= $base ?>pages/pretest.php">แบบทดสอบก่อนเรียน (Pre-test)</a></li>
              <li><a href="<?= $base ?>pages/posttest.php">แบบทดสอบหลังเรียน (Post-test)</a></li>
              <li><a href="<?= $base ?>pages/evaluation.php">แบบประเมินความพึงพอใจ</a></li>
              <li><a href="<?= $base ?>pages/certificate.php">ดาวน์โหลดเกียรติบัตรออนไลน์</a></li>
              <li><a href="<?= $base ?>verify.php">ตรวจสอบเกียรติบัตร (QR Verify)</a></li>
              <li><a href="<?= $base ?>sys_report.php">📊 รายงานผลการดำเนินงาน</a></li>
            </ul>
            <div class="footer-contact-box">
              <strong>โรงเรียนอมก๋อยวิทยาคม จังหวัดเชียงใหม่</strong>
              <span>หมู่ 1 ต.อมก๋อย อ.อมก๋อย จ.เชียงใหม่ 50310</span>
              <span>โทร. 0 5346 7061 · <a href="mailto:admin@omkoi.ac.th">admin@omkoi.ac.th</a> · <a href="https://omkoi.ac.th/" target="_blank" rel="noopener">omkoi.ac.th</a></span>
            </div>
            <div class="footer-admin-links">
              <a href="<?= $base ?>admin/login.php">🔐 ผู้ดูแลระบบอบรม (Admin)</a>
              <a href="<?= $base ?>pages/evaluation_admin.php">💗 จัดการคำถามแบบประเมิน</a>
              <a href="<?= $base ?>smartfarm/admin.php">⚙️ Smart Farm Admin</a>
            </div>
          </div>

          <!-- Column 4: พิกัดศูนย์การเรียนรู้ (2 แห่ง) -->
          <div class="footer-col">
            <h3 class="footer-heading">พิกัดศูนย์การเรียนรู้</h3>
            <div class="footer-map-tabs" role="tablist" aria-label="เลือกพิกัดแผนที่">
              <button type="button" class="footer-map-tab is-active" data-footer-map="omkoi" aria-selected="true">ร.ร.อมก๋อยวิทยาคม</button>
              <button type="button" class="footer-map-tab" data-footer-map="leqs" aria-selected="false">LEQS มรภ.รำไพพรรณี</button>
            </div>
            <p id="footer-map-label" class="footer-map-label">ห้องศูนย์นวัตกรรมและเทคโนโลยีเพื่อการศึกษา<br />โรงเรียนอมก๋อยวิทยาคม อ.อมก๋อย จ.เชียงใหม่</p>
            <div class="footer-map-frame">
              <iframe
                id="footer-map-iframe"
                title="แผนที่โรงเรียนอมก๋อยวิทยาคม อำเภออมก๋อย จังหวัดเชียงใหม่"
                src="https://maps.google.com/maps?q=%E0%B9%82%E0%B8%A3%E0%B8%87%E0%B9%80%E0%B8%A3%E0%B8%B5%E0%B8%A2%E0%B8%99%E0%B8%AD%E0%B8%A1%E0%B8%81%E0%B9%8B%E0%B8%AD%E0%B8%A2%E0%B8%A7%E0%B8%B4%E0%B8%97%E0%B8%A2%E0%B8%B2%E0%B8%84%E0%B8%A1+%E0%B8%AD%E0%B8%B3%E0%B9%80%E0%B8%A0%E0%B8%AD%E0%B8%AD%E0%B8%A1%E0%B8%81%E0%B9%8B%E0%B8%AD%E0%B8%A2+%E0%B8%88%E0%B8%B1%E0%B8%87%E0%B8%AB%E0%B8%A7%E0%B8%B1%E0%B8%94%E0%B9%80%E0%B8%8A%E0%B8%B5%E0%B8%A2%E0%B8%87%E0%B9%83%E0%B8%AB%E0%B8%A1%E0%B9%88&t=&z=14&ie=UTF8&iwloc=&output=embed"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                allowfullscreen
              ></iframe>
            </div>
            <div class="footer-map-links">
              <a
                class="footer-map-btn"
                href="https://www.google.com/maps/search/?api=1&query=%E0%B9%82%E0%B8%A3%E0%B8%87%E0%B9%80%E0%B8%A3%E0%B8%B5%E0%B8%A2%E0%B8%99%E0%B8%AD%E0%B8%A1%E0%B8%81%E0%B9%8B%E0%B8%AD%E0%B8%A2%E0%B8%A7%E0%B8%B4%E0%B8%97%E0%B8%A2%E0%B8%B2%E0%B8%84%E0%B8%A1+%E0%B8%88%E0%B8%B1%E0%B8%87%E0%B8%AB%E0%B8%A7%E0%B8%B1%E0%B8%94%E0%B9%80%E0%B8%8A%E0%B8%B5%E0%B8%A2%E0%B8%87%E0%B9%83%E0%B8%AB%E0%B8%A1%E0%B9%88"
                target="_blank"
                rel="noopener noreferrer"
              >📍 ร.ร.อมก๋อยวิทยาคม ↗</a>
              <a
                class="footer-map-btn"
                href="https://www.google.com/maps/search/?api=1&query=%E0%B8%84%E0%B8%93%E0%B8%B0%E0%B8%A7%E0%B8%B4%E0%B8%97%E0%B8%A2%E0%B8%B2%E0%B8%A8%E0%B8%B2%E0%B8%AA%E0%B8%95%E0%B8%A3%E0%B9%8C%E0%B9%81%E0%B8%A5%E0%B8%B0%E0%B9%80%E0%B8%97%E0%B8%84%E0%B9%82%E0%B8%99%E0%B9%82%E0%B8%A5%E0%B8%A2%E0%B8%B5+%E0%B8%A1%E0%B8%AB%E0%B8%B2%E0%B8%A7%E0%B8%B4%E0%B8%97%E0%B8%A2%E0%B8%B2%E0%B8%A5%E0%B8%B1%E0%B8%A2%E0%B8%A3%E0%B8%B2%E0%B8%8A%E0%B8%A0%E0%B8%B1%E0%B8%8F%E0%B8%A3%E0%B8%B3%E0%B9%84%E0%B8%9E%E0%B8%9E%E0%B8%A3%E0%B8%A3%E0%B8%93%E0%B8%B5"
                target="_blank"
                rel="noopener noreferrer"
              >📍 LEQS มรภ.รำไพพรรณี ↗</a>
            </div>
          </div>
        </div>

        <div class="site-footer-bottom">
          <span>© พ.ศ. 2570 หน่วยบริการวิเคราะห์คุณภาพสิ่งแวดล้อมเพื่อท้องถิ่น (LEQS) คณะวิทยาศาสตร์และเทคโนโลยี มหาวิทยาลัยราชภัฏรำไพพรรณี</span>
          <span>ร่วมกับ โรงเรียนอมก๋อยวิทยาคม จังหวัดเชียงใหม่ · <a href="https://chewa.rbru.ac.th" target="_blank" rel="noopener">chewa.rbru.ac.th</a></span>
        </div>
      </div>
    </footer>

    <dialog id="station-dialog">
      <button class="dialog-close" type="button" aria-label="ปิด">×</button>
      <span id="dialog-number" class="dialog-number">01</span>
      <h2 id="dialog-title">ชื่อฐาน</h2>
      <p id="dialog-description"></p>
      <ul id="dialog-list"></ul>
    </dialog>
    <div id="toast" class="toast" role="status" aria-live="polite">คัดลอกลิงก์แล้ว</div>
    <script src="<?= $base ?>assets/js/site.js" defer></script>
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        // Dropdown click support (mobile + touch)
        document.querySelectorAll('.nav-dropdown-trigger').forEach(function (btn) {
          btn.addEventListener('click', function (e) {
            e.preventDefault();
            var parent = btn.closest('.nav-dropdown');
            var isOpen = parent.classList.contains('is-open');
            document.querySelectorAll('.nav-dropdown.is-open').forEach(function (el) {
              el.classList.remove('is-open');
              var t = el.querySelector('.nav-dropdown-trigger');
              if (t) t.setAttribute('aria-expanded', 'false');
            });
            if (!isOpen) {
              parent.classList.add('is-open');
              btn.setAttribute('aria-expanded', 'true');
            }
          });
        });
        document.addEventListener('click', function (e) {
          if (!e.target.closest('.nav-dropdown')) {
            document.querySelectorAll('.nav-dropdown.is-open').forEach(function (el) {
              el.classList.remove('is-open');
            });
          }
        });

        // Footer dual-location map switcher (Omkoi School / LEQS RBRU)
        var mapIframe = document.getElementById('footer-map-iframe');
        var mapLabel = document.getElementById('footer-map-label');
        var mapTabs = document.querySelectorAll('[data-footer-map]');
        if (mapIframe && mapLabel && mapTabs.length) {
          var mapLocations = {
            omkoi: {
              label: 'ห้องศูนย์นวัตกรรมและเทคโนโลยีเพื่อการศึกษา<br />โรงเรียนอมก๋อยวิทยาคม อ.อมก๋อย จ.เชียงใหม่',
              title: 'แผนที่โรงเรียนอมก๋อยวิทยาคม อำเภออมก๋อย จังหวัดเชียงใหม่',
              src: 'https://maps.google.com/maps?q=%E0%B9%82%E0%B8%A3%E0%B8%87%E0%B9%80%E0%B8%A3%E0%B8%B5%E0%B8%A2%E0%B8%99%E0%B8%AD%E0%B8%A1%E0%B8%81%E0%B9%8B%E0%B8%AD%E0%B8%A2%E0%B8%A7%E0%B8%B4%E0%B8%97%E0%B8%A2%E0%B8%B2%E0%B8%84%E0%B8%A1+%E0%B8%AD%E0%B8%B3%E0%B9%80%E0%B8%A0%E0%B8%AD%E0%B8%AD%E0%B8%A1%E0%B8%81%E0%B9%8B%E0%B8%AD%E0%B8%A2+%E0%B8%88%E0%B8%B1%E0%B8%87%E0%B8%AB%E0%B8%A7%E0%B8%B1%E0%B8%94%E0%B9%80%E0%B8%8A%E0%B8%B5%E0%B8%A2%E0%B8%87%E0%B9%83%E0%B8%AB%E0%B8%A1%E0%B9%88&t=&z=14&ie=UTF8&iwloc=&output=embed'
            },
            leqs: {
              label: 'หน่วยบริการวิเคราะห์คุณภาพสิ่งแวดล้อมเพื่อท้องถิ่น (LEQS)<br />คณะวิทยาศาสตร์และเทคโนโลยี มหาวิทยาลัยราชภัฏรำไพพรรณี จ.จันทบุรี',
              title: 'แผนที่คณะวิทยาศาสตร์และเทคโนโลยี มหาวิทยาลัยราชภัฏรำไพพรรณี',
              src: 'https://maps.google.com/maps?q=%E0%B8%84%E0%B8%93%E0%B8%B0%E0%B8%A7%E0%B8%B4%E0%B8%97%E0%B8%A2%E0%B8%B2%E0%B8%A8%E0%B8%B2%E0%B8%AA%E0%B8%95%E0%B8%A3%E0%B9%8C%E0%B9%81%E0%B8%A5%E0%B8%B0%E0%B9%80%E0%B8%97%E0%B8%84%E0%B9%82%E0%B8%99%E0%B9%82%E0%B8%A5%E0%B8%A2%E0%B8%B5+%E0%B8%A1%E0%B8%AB%E0%B8%B2%E0%B8%A7%E0%B8%B4%E0%B8%97%E0%B8%A2%E0%B8%B2%E0%B8%A5%E0%B8%B1%E0%B8%A2%E0%B8%A3%E0%B8%B2%E0%B8%8A%E0%B8%A0%E0%B8%B1%E0%B8%8F%E0%B8%A3%E0%B8%B3%E0%B9%84%E0%B8%9E%E0%B8%9E%E0%B8%A3%E0%B8%A3%E0%B8%93%E0%B8%B5&t=&z=15&ie=UTF8&iwloc=&output=embed'
            }
          };
          mapTabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
              var key = tab.getAttribute('data-footer-map');
              var loc = mapLocations[key];
              if (!loc) return;
              mapTabs.forEach(function (t) {
                var active = (t === tab);
                t.classList.toggle('is-active', active);
                t.setAttribute('aria-selected', active ? 'true' : 'false');
              });
              mapLabel.innerHTML = loc.label;
              mapIframe.title = loc.title;
              mapIframe.src = loc.src;
            });
          });
        }

        // Gallery lightbox
        var lb = document.getElementById('gallery-lightbox');
        if (lb) {
          var lbImg = document.getElementById('lightbox-img');
          var lbTitle = document.getElementById('lightbox-title');
          var lbCap = document.getElementById('lightbox-caption');
          var lbClose = document.getElementById('lightbox-close');
          document.querySelectorAll('[data-lightbox-src]').forEach(function (card) {
            card.addEventListener('click', function () {
              lbImg.src = card.getAttribute('data-lightbox-src') || '';
              lbImg.alt = card.getAttribute('data-lightbox-title') || '';
              lbTitle.textContent = card.getAttribute('data-lightbox-title') || '';
              lbCap.textContent = card.getAttribute('data-lightbox-caption') || '';
              lb.showModal();
            });
          });
          if (lbClose) lbClose.addEventListener('click', function () { lb.close(); });
          lb.addEventListener('click', function (e) { if (e.target === lb) lb.close(); });
        }
      });
    </script>
  </body>
</html>
