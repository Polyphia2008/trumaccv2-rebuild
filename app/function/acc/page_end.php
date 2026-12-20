<?php
require_once($_SERVER['DOCUMENT_ROOT'] . '/include/foot.php');
echo '<script src="/' . __JS__ . '/acc.js?v=' . filemtime($_SERVER['DOCUMENT_ROOT'] . '/' . __JS__ . '/acc.js') . '"></script>';
