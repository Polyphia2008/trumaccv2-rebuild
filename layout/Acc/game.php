<?php
require_once($_SERVER['DOCUMENT_ROOT'] . '/app/function/acc/bootstrap.php');
preg_match('~^/shop-acc/([a-z0-9-]+)~', parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), $m);
$slug = $m[1] ?? ''; $game = AccModel::game($slug);
if (!$game) { http_response_code(404); require $_SERVER['DOCUMENT_ROOT'] . '/app/insert/error/404.php'; exit; }
$acc_title = $game['name'] . ' - Mua acc'; $acc_desc = 'Danh sách tài khoản ' . $game['name'] . ' đang bán.';
require $_SERVER['DOCUMENT_ROOT'] . '/app/function/acc/page_start.php';

$where = "a.game=? AND a.status='available' AND s.status='active'"; $types = 's'; $params = [$slug];
foreach ($game['fields'] as $k => $f) {
    if ($f['type'] !== 'select') continue;
    $v = $_GET[$k] ?? '';
    if ($v !== '' && array_key_exists($v, $f['options'])) { $where .= " AND JSON_UNQUOTE(JSON_EXTRACT(a.attrs, '$.\"$k\"'))=?"; $types .= 's'; $params[] = $v; }
}
$pmin = (int)($_GET['min'] ?? 0); $pmax = (int)($_GET['max'] ?? 0);
if ($pmin > 0) { $where .= " AND a.price*(100-a.discount)/100>=?"; $types .= 'i'; $params[] = $pmin; }
if ($pmax > 0) { $where .= " AND a.price*(100-a.discount)/100<=?"; $types .= 'i'; $params[] = $pmax; }
$sort = ($_GET['sort'] ?? 'new'); $order = ['new' => 'a.id DESC', 'asc' => 'a.price*(100-a.discount) ASC', 'desc' => 'a.price*(100-a.discount) DESC'][$sort] ?? 'a.id DESC';
$per = 12; $page = max(1, (int)($_GET['page'] ?? 1));
$total = (int)AccModel::one("SELECT COUNT(*) c FROM acc_accounts a JOIN acc_shops s ON s.id=a.shop_id WHERE $where", $types, $params)['c'];
$pages = max(1, (int)ceil($total / $per)); $page = min($page, $pages);
$rows = AccModel::all("SELECT a.* FROM acc_accounts a JOIN acc_shops s ON s.id=a.shop_id WHERE $where ORDER BY $order LIMIT $per OFFSET " . (($page - 1) * $per), $types, $params);
$qs = $_GET; unset($qs['page']); $base = '/shop-acc/' . $slug . ($qs ? '?' . http_build_query($qs) : '');
?>
<main class="container acc-wrap">
  <div class="content-wrap"><div class="content-layout">
    <?php acc_tabs('home'); ?>
    <section class="acc-card">
      <h1 class="acc-title"><i class="ri-gamepad-line"></i> <?= acc_e($game['name']) ?> <span class="acc-muted">(<?= $total ?> tài khoản)</span></h1>
      <form class="acc-filter" method="get" id="acc-filter-form">
        <?php foreach ($game['fields'] as $k => $f): if ($f['type'] !== 'select') continue; ?>
          <select name="<?= acc_e($k) ?>" onchange="this.form.submit()"><option value=""><?= acc_e($f['label']) ?>: Tất cả</option>
            <?php foreach ($f['options'] as $ov => $ol): ?><option value="<?= acc_e($ov) ?>" <?= (($_GET[$k] ?? '') === (string)$ov) ? 'selected' : '' ?>><?= acc_e($ol) ?></option><?php endforeach; ?>
          </select>
        <?php endforeach; ?>
        <input type="number" name="min" placeholder="Giá từ" value="<?= $pmin ?: '' ?>" style="width:110px">
        <input type="number" name="max" placeholder="Giá đến" value="<?= $pmax ?: '' ?>" style="width:110px">
        <select name="sort" onchange="this.form.submit()">
          <option value="new" <?= $sort === 'new' ? 'selected' : '' ?>>Mới nhất</option>
          <option value="asc" <?= $sort === 'asc' ? 'selected' : '' ?>>Giá tăng dần</option>
          <option value="desc" <?= $sort === 'desc' ? 'selected' : '' ?>>Giá giảm dần</option>
        </select>
        <button class="acc-btn sm" type="submit"><i class="ri-search-line"></i> Lọc</button>
        <a class="acc-btn sm alt" href="/shop-acc/<?= acc_e($slug) ?>">Xóa lọc</a>
      </form>
      <?php if (!$rows): ?><div class="acc-empty"><i class="ri-inbox-line" style="font-size:36px"></i><br>Không có tài khoản phù hợp.</div>
      <?php else: ?><div class="acc-grid" id="acc-list"><?php foreach ($rows as $a) acc_card_item($a); ?></div><?php endif; ?>
      <?php acc_pager($page, $pages, $base); ?>
    </section>
  </div></div>
</main>
<?php require $_SERVER['DOCUMENT_ROOT'] . '/app/function/acc/page_end.php'; ?>
