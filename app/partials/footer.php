<?php
// 법정 표시 항목: 관리자 설정에 값이 들어오면 표시됩니다(소속 법인 확인 후 입력).
$legal = [];
if (setting('office_name') !== '')    { $legal[] = '중개사무소 ' . setting('office_name'); }
if (setting('office_ceo') !== '')     { $legal[] = '대표 ' . setting('office_ceo'); }
if (setting('office_reg_no') !== '')  { $legal[] = '등록번호 ' . setting('office_reg_no'); }
if (setting('office_address') !== '') { $legal[] = '소재지 ' . setting('office_address'); }
?>
<footer class="site-footer">
  <div class="wrap">
    <div>
      <b>지혜로운빌딩 이지혜 공인중개사</b>
      <p>BSN빌사남중개법인 · 팀장 이지혜</p>
      <p>연락처 <a href="<?= e($tel) ?>" class="plain"><?= e($phone) ?></a></p>
      <?php if ($legal): ?><p class="legal"><?= e(implode(' · ', $legal)) ?></p><?php endif; ?>
      <p><a href="privacy.php" class="plain policy">개인정보처리방침</a></p>
      <p>© 2026 지혜로운빌딩. All rights reserved.</p>
    </div>
    <div class="links">
      <a href="<?= e(href_url(setting('sns_youtube'))) ?>" target="_blank" rel="noopener">유튜브</a>
      <a href="<?= e(href_url(setting('sns_instagram'))) ?>" target="_blank" rel="noopener">인스타그램</a>
      <a href="<?= e(href_url(setting('sns_blog'))) ?>" target="_blank" rel="noopener">블로그</a>
      <a href="<?= e(href_url(setting('sns_threads'))) ?>" target="_blank" rel="noopener">스레드</a>
    </div>
  </div>
</footer>
