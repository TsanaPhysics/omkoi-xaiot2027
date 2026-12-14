<?php
$speakers = [
    [
        'name' => 'ผศ.อรรถกร คำฉัตร',
        'badge' => 'ฐานที่ 1 & ฐานที่ 3',
        'role' => 'วิทยากรประจำระบบสมาร์ทฟาร์มและการควบคุมในโรงเรือน',
        'avatar' => 'assets/images/speakers/ghibli_pixar_attakorn.jpg',
        'stations' => [
            'ฐานที่ 1: ส่วนประกอบและการติดตั้งระบบสมาร์ทฟาร์มในโรงเรือน',
            'ฐานที่ 3: การควบคุมสภาพแวดล้อมและระบบน้ำในโรงเรือน',
        ],
    ],
    [
        'name' => 'ผศ.ดร.ชีวะ ทัศนา',
        'badge' => 'ฐานที่ 1 & ฐานที่ 4',
        'role' => 'วิทยากรประจำระบบสมาร์ทฟาร์มและ GLOBE xAIoT',
        'avatar' => 'assets/images/speakers/ghibli_pixar_chewa.jpg',
        'stations' => [
            'ฐานที่ 1: ส่วนประกอบและการติดตั้งระบบสมาร์ทฟาร์มในโรงเรือน',
            'ฐานที่ 4: GLOBE xAIoT จากข้อมูลเซนเซอร์สู่แดชบอร์ดและปัญญาประดิษฐ์',
        ],
    ],
    [
        'name' => 'ผศ.ดร.ณมนรัก คำฉัตร',
        'badge' => 'ฐานที่ 2 & ฐานที่ 3',
        'role' => 'วิทยากรประจำการตรวจวัดสิ่งแวดล้อม GLOBE และระบบโรงเรือน',
        'avatar' => 'assets/images/speakers/ghibli_pixar_namonrak.jpg',
        'stations' => [
            'ฐานที่ 2: การตรวจวัดสิ่งแวดล้อมตามแนวทาง GLOBE ภายใต้การเปลี่ยนแปลงสภาพภูมิอากาศ',
            'ฐานที่ 3: การควบคุมสภาพแวดล้อมและระบบน้ำในโรงเรือน',
        ],
    ],
    [
        'name' => 'ผศ.ดร.จิรภัทร จันทมาลี',
        'badge' => 'ฐานที่ 2 & ฐานที่ 4',
        'role' => 'วิทยากรประจำการตรวจวัดสิ่งแวดล้อม GLOBE และ GLOBE xAIoT',
        'avatar' => 'assets/images/speakers/ghibli_pixar_jirapat.jpg',
        'stations' => [
            'ฐานที่ 2: การตรวจวัดสิ่งแวดล้อมตามแนวทาง GLOBE ภายใต้การเปลี่ยนแปลงสภาพภูมิอากาศ',
            'ฐานที่ 4: GLOBE xAIoT จากข้อมูลเซนเซอร์สู่แดชบอร์ดและปัญญาประดิษฐ์',
        ],
    ],
    [
        'name' => 'รศ.ดร.นิภัทร เปี่ยมอรุณ',
        'badge' => 'ทีมงานวิชาการ LEQS',
        'role' => 'ทีมงานวิชาการหน่วย LEQS · สาขาวิชาเคมีวิเคราะห์ คณะวิทยาศาสตร์และเทคโนโลยี มรภ.รำไพพรรณี',
        'avatar' => 'assets/images/speakers/ghibli_pixar_nipat.jpg',
        'stations' => [
            'การวิเคราะห์คุณภาพสิ่งแวดล้อมและมาตรฐานห้องปฏิบัติการ',
            'ที่ปรึกษาเชิงวิชาการด้านเคมีวิเคราะห์และการสอบเทียบ',
        ],
    ],
    [
        'name' => 'รศ.ดร.นันทพร มูลรังษี',
        'badge' => 'ทีมงานวิชาการ LEQS',
        'role' => 'ทีมงานวิชาการหน่วย LEQS · สาขาวิชาเคมีวิเคราะห์ คณะวิทยาศาสตร์และเทคโนโลยี มรภ.รำไพพรรณี',
        'avatar' => 'assets/images/speakers/ghibli_pixar_nantaporn.jpg',
        'stations' => [
            'การตรวจวิเคราะห์คุณภาพดิน น้ำ และสิ่งแวดล้อม',
            'ที่ปรึกษาเชิงวิชาการด้านการตรวจวัดและประเมินคุณภาพสิ่งแวดล้อม',
        ],
    ],
];
?>
<section id="speakers" class="speakers-section section" aria-labelledby="speakers-title">
  <div class="section-heading">
    <div>
      <span class="kicker">ทีมวิทยากร · LEQS RBRU</span>
      <h2 id="speakers-title">คณะวิทยากรประจำฐานปฏิบัติการ</h2>
    </div>
    <p>หน่วยบริการวิเคราะห์คุณภาพสิ่งแวดล้อมเพื่อท้องถิ่น (LEQS) คณะวิทยาศาสตร์และเทคโนโลยี มหาวิทยาลัยราชภัฏรำไพพรรณี</p>
  </div>
  <div class="speakers-grid">
    <?php foreach ($speakers as $speaker): ?>
      <article class="speaker-card">
        <div class="speaker-avatar">
          <img
            src="<?= htmlspecialchars($speaker['avatar'], ENT_QUOTES, 'UTF-8') ?>"
            alt="<?= htmlspecialchars('ภาพวิทยากร ' . $speaker['name'], ENT_QUOTES, 'UTF-8') ?>"
            width="112"
            height="112"
            loading="lazy"
          />
        </div>
        <span class="speaker-badge"><?= htmlspecialchars($speaker['badge'], ENT_QUOTES, 'UTF-8') ?></span>
        <h3><?= htmlspecialchars($speaker['name'], ENT_QUOTES, 'UTF-8') ?></h3>
        <p class="speaker-role"><?= htmlspecialchars($speaker['role'], ENT_QUOTES, 'UTF-8') ?></p>
        <ul class="speaker-stations">
          <?php foreach ($speaker['stations'] as $station): ?>
            <li><?= htmlspecialchars($station, ENT_QUOTES, 'UTF-8') ?></li>
          <?php endforeach; ?>
        </ul>
      </article>
    <?php endforeach; ?>
  </div>
</section>
