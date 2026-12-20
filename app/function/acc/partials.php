<?php
/** Các mảnh giao diện dùng lại. */
function acc_card_item(array $a): void
{
    $g = AccModel::game($a['game']); $price = AccModel::finalPrice($a);
    $attrs = json_decode($a['attrs'] ?? '{}', true) ?: [];
    echo '<a class="acc-item" href="/shop-acc/acc/' . acc_e($a['code']) . '"><div class="thumb">';
    echo '<img class="lazyload" src="' . acc_e(AccModel::imgUrl(AccModel::thumb($a))) . '" alt="' . acc_e($g['name'] ?? '') . '">';
    echo '<span class="code">#' . acc_e($a['code']) . '</span>';
    if ($a['discount'] > 0) echo '<span class="sale">-' . (int)$a['discount'] . '%</span>';
    echo '</div><div class="body"><b>' . acc_e($g['name'] ?? $a['game']) . '</b><div class="attrs">';
    $n = 0;
    foreach (($g['fields'] ?? []) as $k => $f) {
        $v = $attrs[$k] ?? ''; if ($v === '' || $n >= 3) continue;
        echo '<span class="acc-chip">' . acc_e($f['label']) . ': ' . acc_e(AccModel::attrLabel($a['game'], $k, $v)) . '</span>'; $n++;
    }
    echo '</div><div class="acc-price"><b>' . AccModel::money($price) . '</b>';
    if ($a['discount'] > 0) echo '<s>' . AccModel::money($a['price']) . '</s>';
    echo '</div></div></a>';
}

function acc_pager(int $page, int $pages, string $base): void
{
    if ($pages <= 1) return;
    $sep = strpos($base, '?') === false ? '?' : '&';
    echo '<div class="acc-pager">';
    for ($i = 1; $i <= $pages; $i++) echo '<a class="' . ($i === $page ? 'active' : '') . '" href="' . acc_e($base . $sep . 'page=' . $i) . '">' . $i . '</a>';
    echo '</div>';
}

function acc_status_badge(string $s): string
{
    $m = ['available' => ['ok', 'Đang bán'], 'hidden' => ['wait', 'Đang ẩn'], 'sold' => ['bad', 'Đã bán'],
          'pending' => ['wait', 'Chờ duyệt'], 'active' => ['ok', 'Hoạt động'], 'banned' => ['bad', 'Bị khóa'],
          'done' => ['ok', 'Đã chuyển'], 'rejected' => ['bad', 'Từ chối'], 'xuly' => ['wait', 'Chờ xử lý'], 'thanhcong' => ['ok', 'Thành công'], 'thatbai' => ['bad', 'Thất bại']];
    [$c, $t] = $m[$s] ?? ['wait', $s];
    return '<span class="acc-badge ' . $c . '">' . $t . '</span>';
}
