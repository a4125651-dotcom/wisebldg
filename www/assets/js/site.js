(function () {
  'use strict';
  var $ = function (id) { return document.getElementById(id); };
  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* 유튜브: 썸네일을 누르면 페이지 안에서 바로 재생 (영상 막힘 대비로 썸네일은 유튜브 링크) */
  var yt = $('ytbox');
  if (yt) {
    yt.addEventListener('click', function (e) {
      var id = yt.getAttribute('data-yt');
      if (!id) return;
      e.preventDefault();
      var w = document.createElement('div');
      w.className = 'ytlive';
      var f = document.createElement('iframe');
      f.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(id) + '?autoplay=1&rel=0&playsinline=1';
      f.title = '지혜로운빌딩 유튜브 영상';
      f.allow = 'accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture; web-share';
      f.allowFullscreen = true;
      f.referrerPolicy = 'strict-origin-when-cross-origin';
      w.appendChild(f);
      yt.replaceWith(w);
    });
  }

  /* 모바일 고정 전화 버튼: 메인 전화 버튼이 보이는 동안 숨김 */
  var bar = $('mbar'), heroCall = $('heroCall');
  if (bar && heroCall && 'IntersectionObserver' in window) {
    bar.classList.add('off');
    new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { bar.classList.toggle('off', en.isIntersecting); });
    }).observe(heroCall);
  }

  /* 상담 신청: 새로고침 없이 저장 */
  var form = $('f');
  if (!form) return;
  var btn = $('submitBtn');
  var fields = { name: $('nm'), phone: $('ph'), agree: $('ag') };

  function setErr(key, msg) {
    var el = $('err-' + key);
    if (el) el.textContent = msg || '';
    if (fields[key]) fields[key].setAttribute('aria-invalid', msg ? 'true' : 'false');
  }
  function clearErrs() { ['name', 'phone', 'agree', 'form'].forEach(function (k) { setErr(k, ''); }); }

  function validate() {
    var ok = true, first = null;
    var name = fields.name.value.trim(), phone = fields.phone.value.trim();
    if (!name) { setErr('name', '성함을 입력해 주세요.'); ok = false; first = first || fields.name; }
    if (!phone) { setErr('phone', '연락처를 입력해 주세요.'); ok = false; first = first || fields.phone; }
    else if (!/^[0-9-]+$/.test(phone) || !/^0\d{8,10}$/.test(phone.replace(/-/g, ''))) {
      setErr('phone', '연락처를 다시 확인해 주세요.'); ok = false; first = first || fields.phone;
    }
    if (!fields.agree.checked) { setErr('agree', '개인정보 수집·이용에 동의해 주세요.'); ok = false; first = first || fields.agree; }
    if (first) first.focus();
    return ok;
  }

  fields.phone.addEventListener('input', function () {
    var v = fields.phone.value.replace(/[^0-9-]/g, '');
    if (v !== fields.phone.value) fields.phone.value = v;
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    clearErrs();
    if (!validate()) return;
    btn.disabled = true;
    btn.textContent = '접수 중…';
    fetch(form.action, {
      method: 'POST',
      body: new FormData(form),
      headers: { 'Accept': 'application/json' },
      credentials: 'same-origin'
    }).then(function (res) {
      return res.json().catch(function () { return { ok: false }; });
    }).then(function (data) {
      if (data && data.ok) {
        form.innerHTML = '<div class="done" role="status"><b>신청이 접수됐어요. 곧 연락드리겠습니다.</b></div>';
        form.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'nearest' });
        return;
      }
      if (data && data.errors) {
        Object.keys(data.errors).forEach(function (k) { setErr(k, data.errors[k]); });
      } else {
        setErr('form', (data && data.message) || '접수하지 못했어요. 잠시 후 다시 시도하거나 전화 주세요.');
      }
      btn.disabled = false;
      btn.textContent = '상담 신청하기';
    }).catch(function () {
      setErr('form', '네트워크 오류로 접수하지 못했어요. 잠시 후 다시 시도하거나 전화 주세요.');
      btn.disabled = false;
      btn.textContent = '상담 신청하기';
    });
  });
})();
