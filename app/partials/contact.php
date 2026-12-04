<section class="band contact" id="contact">
  <div class="wrap grid">
    <div>
      <p class="label">상담 신청</p>
      <h2 class="oneline">어떤 빌딩 고민이든, 말씀해 주세요</h2>
      <p class="lead">성함과 연락처만 남겨 주시면 직접 연락드립니다.<br>바로 통화를 원하시면 아래 번호로 전화 주세요.</p>
      <a class="phone" href="<?= e($tel) ?>"><?= icon_phone(30) ?><?= e($phone) ?></a>
      <p class="note nowrap"><span class="pc-only">PC에서는 전화 연결이 되지 않아요. 위 번호로 직접 걸어 주세요.</span><span class="mo-only">번호를 누르면 바로 전화가 연결됩니다.</span></p>
    </div>
    <form id="f" class="cform" action="consult.php" method="post" novalidate>
      <input type="hidden" name="token" value="<?= e($token) ?>">
      <div class="hp" aria-hidden="true"><label>웹사이트<input name="website" tabindex="-1" autocomplete="off"></label></div>
      <label>성함<input id="nm" name="name" autocomplete="name" placeholder="홍길동" maxlength="50" required aria-describedby="err-name"></label>
      <p class="ferr" id="err-name" role="alert"></p>
      <label>연락처<input id="ph" name="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="010-0000-0000" maxlength="20" required aria-describedby="err-phone"></label>
      <p class="ferr" id="err-phone" role="alert"></p>
      <div class="agree">
        <label class="chk"><input type="checkbox" id="ag" name="agree" value="1" required aria-describedby="err-agree"><span>[필수] 개인정보 수집·이용에 동의합니다.</span></label>
        <details>
          <summary>더보기</summary>
          <div class="agree-body">
            <p><b>수집 항목</b> 성함, 연락처</p>
            <p><b>수집 목적</b> 상담 신청에 따른 연락</p>
            <p><b>보관 기간</b> 신청일로부터 <?= e(retention_label()) ?> (기간이 지나면 자동 삭제)</p>
            <p>개인정보 수집·이용에 동의하지 않으실 수 있으며, 동의하지 않으시면 상담 신청이 제한됩니다.</p>
            <p><a href="privacy.php">개인정보처리방침 전문 보기</a></p>
          </div>
        </details>
        <p class="ferr" id="err-agree" role="alert"></p>
      </div>
      <button class="btn gold full" type="submit" id="submitBtn">상담 신청하기</button>
      <p class="ferr" id="err-form" role="alert"></p>
    </form>
  </div>
</section>
