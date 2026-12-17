<?php
/**
 * Footer สาธารณะ + Mobile Photo CTA + โหลด JS
 */

$galleryUrl = setting('gallery_url', '#');
$phone = setting('contact_phone', '');
$email = setting('contact_email', '');
$fbUrl = setting('facebook_url', '');
$ytUrl = setting('youtube_url', '');
?>
</main>

<footer class="site-footer">
  <svg class="river" aria-hidden="true" style="position:relative;opacity:.8"><use href="#river"/></svg>
  <div class="container foot">
    <div>
      <div class="fbrand">
        <img src="<?= e(base_url('assets/img/temp/emblem.webp')) ?>" alt="" width="54" height="62">
        <div>
          <strong>๙ ราชมงคลร่วมใจสืบสานวัฒนธรรมไทย ครั้งที่ ๑๗</strong>
          <p>และโครงการสัมมนาเชิงปฏิบัติการเพื่อการพัฒนาเครือข่ายประกันคุณภาพกิจกรรมนักศึกษา ๙ มทร.</p>
        </div>
      </div>
    </div>
    <div>
      <h4>ข้อมูลเพิ่มเติม</h4>
      <ul>
        <li><a href="<?= e(base_url('pass.php')) ?>">My Pass · บัตรประจำตัวดิจิทัล</a></li>
        <li><a href="<?= e(base_url('universities.php')) ?>">เครือข่าย ๙ มหาวิทยาลัยเทคโนโลยีราชมงคล</a></li>
        <li><a href="<?= e(base_url('downloads.php')) ?>">ดาวน์โหลดเอกสารและไฟล์โลโก้</a></li>
        <li><a href="<?= e(base_url('admin/login.php')) ?>">เข้าสู่ระบบผู้ดูแล</a></li>
      </ul>
    </div>
    <div>
      <h4>ติดต่อ</h4>
      <ul>
        <li>สภานักศึกษาและองค์การนักศึกษา มทร.พระนคร</li>
        <li><?= $phone !== '' ? 'โทร. ' . e(th_digits($phone)) : 'โทร. —' ?></li>
        <li><?= $email !== '' ? 'อีเมล ' . e($email) : 'อีเมล —' ?></li>
        <li>
          <?php if ($fbUrl !== ''): ?><a href="<?= e($fbUrl) ?>" target="_blank" rel="noopener">Facebook</a><?php else: ?><span>Facebook</span><?php endif; ?>
          ·
          <?php if ($ytUrl !== ''): ?><a href="<?= e($ytUrl) ?>" target="_blank" rel="noopener">YouTube</a><?php else: ?><span>YouTube</span><?php endif; ?>
        </li>
      </ul>
    </div>
  </div>
  <div class="container copy">
    <span>© ๒๕๗๐ มหาวิทยาลัยเทคโนโลยีราชมงคลพระนคร</span>
    <span>ตราสัญลักษณ์ออกแบบโดย ผศ.ยอดศักดิ์ ประชาราษฎร์ มทร.อีสาน</span>
  </div>
</footer>

<div class="mobile-cta" id="mobileCta">
  <a class="btn btn-tonal btn-mypass-mobile" href="<?= e(base_url('pass.php')) ?>"><svg><use href="#i-pass"/></svg>My Pass</a>
  <a class="btn btn-gold js-gallery" href="<?= e($galleryUrl) ?>" target="_blank" rel="noopener"><svg><use href="#i-photo"/></svg>รับรูปภาพกิจกรรม</a>
</div>

<?php if (isset($siteJsonPayload)): ?>
<script>window.RMUT17_DATA = <?= json_encode($siteJsonPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;</script>
<?php endif; ?>
<script src="<?= e(base_url('assets/js/site.js')) ?>"></script>
</body>
</html>
