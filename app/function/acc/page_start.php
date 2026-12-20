<?php
/** Include ở phạm vi global: đặt $acc_title / $acc_desc trước khi require. */
$options_header = ['title' => ($acc_title ?? 'Shop Acc') . ' | ' . $TD->Setting('name-site'), 'description' => ($acc_desc ?? '') ?: $TD->Setting('description')];
require_once($_SERVER['DOCUMENT_ROOT'] . '/include/head.php');
echo '<link rel="stylesheet" href="/' . __CSS__ . '/acc.css?v=' . filemtime($_SERVER['DOCUMENT_ROOT'] . '/' . __CSS__ . '/acc.css') . '">';
require_once($_SERVER['DOCUMENT_ROOT'] . '/include/nav.php');
