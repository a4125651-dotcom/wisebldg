<?php
$thumb = $ytId === 'quoDQGFdg1w' ? 'assets/img/video-thumb.jpg' : 'https://i.ytimg.com/vi/' . rawurlencode($ytId) . '/hqdefault.jpg';
$thumbAlt = $ytId === 'quoDQGFdg1w' ? '지혜로운빌딩 유튜브 영상: 북촌 넘버원 매물' : '지혜로운빌딩 유튜브 영상';
$snsItems = [
    ['key' => 'sns_youtube',   'name' => '유튜브',      'cls' => 'yt-c', 'type' => 'youtube',
     'svg' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="#fff" aria-hidden="true"><path d="M9 7l8 5-8 5z"/></svg>'],
    ['key' => 'sns_instagram', 'name' => '인스타그램',  'cls' => 'ig-c', 'type' => 'instagram',
     'svg' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 9h3l2-3h6l2 3h3v10H4z"/><circle cx="12" cy="13" r="3.2"/></svg>'],
    ['key' => 'sns_blog',      'name' => '네이버 블로그', 'cls' => 'nb-c', 'type' => 'blog',
     'svg' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 19l1-4L16 5l3 3L9 18z"/><path d="M14 7l3 3"/></svg>'],
    ['key' => 'sns_threads',   'name' => '스레드',      'cls' => 'th-c', 'type' => 'threads',
     'svg' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 6h14v9H10l-4 3v-3H5z"/></svg>'],
];
?>
<section class="band" id="channel">
  <div class="wrap ch">
    <a class="yt" id="ytbox" href="https://www.youtube.com/watch?v=<?= e($ytId) ?>" target="_blank" rel="noopener" data-yt="<?= e($ytId) ?>" aria-label="유튜브 영상 재생">
      <img src="<?= e($thumb) ?>" alt="<?= e($thumbAlt) ?>" width="800" height="450" loading="lazy" decoding="async">
      <span class="play"><svg width="26" height="26" viewBox="0 0 26 26" aria-hidden="true"><path d="M8 5l14 8-14 8z" fill="#15253D"/></svg></span>
    </a>
    <div>
      <p class="label">인사이트</p>
      <h2 class="oneline">빌딩 시장, 영상으로 먼저 만나보세요</h2>
      <p class="lead">유튜브에서 ‘지혜로운빌딩’을 검색해 보세요. 인스타그램, 블로그, 스레드에서도 소식을 전합니다.</p>
      <div class="sns">
        <?php foreach ($snsItems as $s): $url = setting($s['key']); ?>
        <a href="<?= e(href_url($url)) ?>" target="_blank" rel="noopener"><i class="ic <?= e($s['cls']) ?>"><?= $s['svg'] ?></i><b><?= e($s['name']) ?></b><span><?= e(sns_handle($url, $s['type'])) ?></span></a>
        <?php endforeach; ?>
        <?php if ($media): ?>
        <details class="wide ms">
          <summary><i class="ic ms-c"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5h13v14H6a2 2 0 0 1-2-2z"/><path d="M17 9h3v8a2 2 0 0 1-2 2"/><path d="M7 9h7M7 13h7M7 16h4"/></svg></i><b>미디어 출연</b><span aria-hidden="true"></span></summary>
          <ul>
            <?php foreach ($media as $m): ?>
            <li><a href="<?= e(href_url($m['url'])) ?>" target="_blank" rel="noopener"><em><?= e($m['outlet']) ?><?= $m['label'] !== '' ? ' · ' . e($m['label']) : '' ?></em><?= e($m['title']) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </details>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
