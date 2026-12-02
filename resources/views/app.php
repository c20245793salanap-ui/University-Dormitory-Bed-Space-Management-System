<!DOCTYPE html>
<html lang="<?php

use Illuminate\Foundation\Vite;
use Inertia\Ssr\SsrState;

?><?= htmlspecialchars(str_replace('_', '-', app()->getLocale()), ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
    <title>Dormwise</title>
    <?php
        $vite = app(Vite::class);
echo $vite->reactRefresh();
echo $vite(['resources/css/app.css', 'resources/js/app.tsx']);

$ssrResponse = app(SsrState::class)->setPage($page)->dispatch();
if ($ssrResponse) {
    echo $ssrResponse->head;
}
?>
</head>
<body>
    <?php
    if ($ssrResponse) {
        echo $ssrResponse->body;
    } else {
        echo '<script data-page="app" type="application/json">'
            .json_encode($page, JSON_HEX_TAG)
            .'</script><div id="app"></div>';
    }
?>
</body>
</html>
