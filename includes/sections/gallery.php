<?php
$trPdo = function_exists('tr_pdo') ? tr_pdo() : null;
$galleryItems = [];
if ($trPdo) {
    try {
        $galleryItems = $trPdo->query('SELECT * FROM tr_gallery WHERE is_published = 1 ORDER BY sort_order ASC, id DESC LIMIT 12')->fetchAll();
    } catch (Throwable $e) {
        $galleryItems = [];
    }
}
?>
<?php if ($galleryItems !== []): ?>
<section id="gallery" class="section" aria-labelledby="gallery-title">
  <div class="section-heading">
    <div>
      <span class="kicker">Field &amp; Workshop Gallery</span>
      <h2 id="gallery-title">ภาพภาคสนามและกิจกรรมการอบรม</h2>
    </div>
    <p>ภาพอุปกรณ์จริงและบรรยากาศการอบรมที่โรงเรียนอมก๋อยวิทยาคม (คลิกที่ภาพเพื่อขยายเต็มจอ · ผู้ดูแลสามารถอัปโหลดภาพวันอบรมเพิ่มได้จากระบบหลังบ้าน)</p>
  </div>
  <div class="gallery-grid">
    <?php foreach ($galleryItems as $item): ?>
      <button
        type="button"
        class="gallery-card"
        data-lightbox-src="<?= tr_e($item['file_path']) ?>"
        data-lightbox-title="<?= tr_e($item['title']) ?>"
        data-lightbox-caption="<?= tr_e($item['caption']) ?>"
      >
        <img class="gallery-thumb" src="<?= tr_e($item['file_path']) ?>" alt="<?= tr_e($item['title']) ?>" loading="lazy" />
        <div class="gallery-caption">
          <strong><?= tr_e($item['title']) ?></strong>
          <span><?= tr_e($item['caption']) ?></span>
        </div>
      </button>
    <?php endforeach; ?>
  </div>
</section>

<dialog id="gallery-lightbox" class="lightbox-dialog" aria-label="ดูภาพขนาดใหญ่">
  <div class="lightbox-body">
    <button type="button" class="lightbox-close" id="lightbox-close" aria-label="ปิด">×</button>
    <img id="lightbox-img" src="" alt="" />
    <div class="lightbox-info">
      <div>
        <strong id="lightbox-title" style="display:block;font-size:16px;"></strong>
        <span id="lightbox-caption" style="font-size:13.5px;color:#cbd5e1;"></span>
      </div>
    </div>
  </div>
</dialog>
<?php endif; ?>
