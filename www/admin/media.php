<?php
require __DIR__ . '/../_boot.php';
require APP_DIR . '/lib/admin.php';
enforce_https();
$admin = require_admin();
$pdo = db();
if (!$pdo) {
    admin_header('미디어 출연', 'media.php', $admin);
    echo '<p class="warn">DB에 연결할 수 없습니다.</p>';
    admin_footer();
    exit;
}

function media_input(): array
{
    return [
        'outlet' => str_cut(trim((string) ($_POST['outlet'] ?? '')), 50),
        'label'  => str_cut(trim((string) ($_POST['label'] ?? '')), 50),
        'title'  => str_cut(trim((string) ($_POST['title'] ?? '')), 255),
        'url'    => str_cut(trim((string) ($_POST['url'] ?? '')), 500),
        'is_visible' => isset($_POST['is_visible']) ? 1 : 0,
    ];
}

function media_error(array $m): string
{
    if ($m['outlet'] === '' || $m['title'] === '' || $m['url'] === '') {
        return '매체, 제목, 링크는 꼭 입력해 주세요.';
    }
    if (!valid_url($m['url'])) {
        return '링크는 http:// 또는 https:// 로 시작하는 주소여야 합니다.';
    }
    return '';
}

/** 순서를 1부터 다시 매깁니다 */
function renumber(PDO $pdo): void
{
    $ids = $pdo->query('SELECT id FROM media_items ORDER BY sort_order ASC, id DESC')->fetchAll(PDO::FETCH_COLUMN);
    $up = $pdo->prepare('UPDATE media_items SET sort_order = ? WHERE id = ?');
    foreach ($ids as $i => $id) {
        $up->execute([$i + 1, $id]);
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    check_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'add') {
        $m = media_input();
        $err = media_error($m);
        if ($err) {
            flash($err);
        } else {
            // 새 항목은 맨 위(최신)로
            $pdo->exec('UPDATE media_items SET sort_order = sort_order + 1');
            $pdo->prepare('INSERT INTO media_items (outlet, label, title, url, sort_order, is_visible, created_at) VALUES (?, ?, ?, ?, 1, ?, ?)')
                ->execute([$m['outlet'], $m['label'], $m['title'], $m['url'], $m['is_visible'], now()]);
            flash('추가했습니다.');
        }
    } elseif ($action === 'update' && $id) {
        $m = media_input();
        $err = media_error($m);
        if ($err) {
            flash($err);
        } else {
            $pdo->prepare('UPDATE media_items SET outlet = ?, label = ?, title = ?, url = ?, is_visible = ? WHERE id = ?')
                ->execute([$m['outlet'], $m['label'], $m['title'], $m['url'], $m['is_visible'], $id]);
            flash('저장했습니다.');
        }
    } elseif ($action === 'delete' && $id) {
        $pdo->prepare('DELETE FROM media_items WHERE id = ?')->execute([$id]);
        renumber($pdo);
        flash('삭제했습니다.');
    } elseif (($action === 'up' || $action === 'down') && $id) {
        renumber($pdo);
        $rows = $pdo->query('SELECT id, sort_order FROM media_items ORDER BY sort_order ASC')->fetchAll();
        foreach ($rows as $i => $row) {
            if ((int) $row['id'] === $id) {
                $j = $action === 'up' ? $i - 1 : $i + 1;
                if (isset($rows[$j])) {
                    $up = $pdo->prepare('UPDATE media_items SET sort_order = ? WHERE id = ?');
                    $up->execute([$rows[$j]['sort_order'], $id]);
                    $up->execute([$row['sort_order'], $rows[$j]['id']]);
                }
                break;
            }
        }
    }
    redirect('media.php' . ($id ? '#m' . $id : ''));
}

$items = $pdo->query('SELECT * FROM media_items ORDER BY sort_order ASC, id DESC')->fetchAll();

admin_header('미디어 출연', 'media.php', $admin);
?>
<div class="head">
  <h1>미디어 출연</h1>
  <p class="sub">위에서부터 사이트에 보이는 순서입니다. 숨김 항목은 사이트에 나오지 않습니다.</p>
</div>

<details class="panel add" <?= $items ? '' : 'open' ?>>
  <summary>+ 새 항목 추가</summary>
  <form method="post" class="mform">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <div class="two">
      <label>매체<input name="outlet" placeholder="예: 땅집고" required maxlength="50"></label>
      <label>날짜 또는 구분<input name="label" placeholder="예: 2026.04.28 / 유튜브" maxlength="50"></label>
    </div>
    <label>제목<input name="title" required maxlength="255"></label>
    <label>링크(원문 주소)<input name="url" type="url" placeholder="https://" required maxlength="500"></label>
    <label class="inline"><input type="checkbox" name="is_visible" value="1" checked> 사이트에 표시</label>
    <button class="btn" type="submit">추가</button>
  </form>
</details>

<div class="list">
<?php foreach ($items as $i => $m): ?>
  <article class="item<?= (int) $m['is_visible'] ? '' : ' hidden-item' ?>" id="m<?= (int) $m['id'] ?>">
    <form method="post" class="mform">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
      <div class="two">
        <label>매체<input name="outlet" value="<?= e($m['outlet']) ?>" required maxlength="50"></label>
        <label>날짜 또는 구분<input name="label" value="<?= e($m['label']) ?>" maxlength="50"></label>
      </div>
      <label>제목<input name="title" value="<?= e($m['title']) ?>" required maxlength="255"></label>
      <label>링크<input name="url" type="url" value="<?= e($m['url']) ?>" required maxlength="500"></label>
      <label class="inline"><input type="checkbox" name="is_visible" value="1"<?= (int) $m['is_visible'] ? ' checked' : '' ?>> 사이트에 표시</label>
      <div class="actions">
        <button class="btn small" name="action" value="update" type="submit">저장</button>
        <button class="btn small ghost" name="action" value="up" type="submit" formnovalidate<?= $i === 0 ? ' disabled' : '' ?> aria-label="위로">▲</button>
        <button class="btn small ghost" name="action" value="down" type="submit" formnovalidate<?= $i === count($items) - 1 ? ' disabled' : '' ?> aria-label="아래로">▼</button>
        <a class="link" href="<?= e(href_url($m['url'])) ?>" target="_blank" rel="noopener">원문 열기</a>
        <button class="btn small danger" name="action" value="delete" type="submit" formnovalidate onclick="return confirm('이 항목을 삭제할까요?')">삭제</button>
      </div>
    </form>
  </article>
<?php endforeach; ?>
</div>
<?php admin_footer(); ?>
