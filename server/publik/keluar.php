<?php
require __DIR__ . '/muat.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    periksaFormulir();
    $_SESSION = [];
    session_regenerate_id(true);
}
alihkan('kuliah.php');
