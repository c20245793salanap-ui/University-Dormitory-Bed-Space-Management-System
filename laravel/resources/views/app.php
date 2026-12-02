<!DOCTYPE html>
<html lang="<?php

use Illuminate\Foundation\Vite;

?><?= str_replace('_', '-', app()->getLocale()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <meta name="theme-color" content="#173c33">
    <title>Dormitory | <?= e(config('app.name', 'Dormitory')) ?></title>
    <link rel="stylesheet" href="/css/dormitory-simple.css">
    <?= app(Vite::class)(['resources/css/app.css', 'resources/js/app.tsx']) ?>
</head>
<body class="<?= in_array($page ?? 'home', ['login', 'register', 'forgot-password', 'reset-password'], true) ? 'login-page' : '' ?>">
    <div id="root"></div>
    <?php if (($page ?? 'home') === 'home') { ?>
        <noscript>
            <main>
                <h1>Dormitory overview</h1>
                <p>Enable JavaScript to view live dormitory data.</p>
                <?php if (isset($pageProps['initialData'])) { ?>
                    <p><?= e($pageProps['initialData']['occupancyRate']) ?>% of active bed spaces</p>
                    <?php foreach ($pageProps['initialData']['rooms'] as $room) { ?>
                        <p><?= e($room['dorm_building']['name']) ?> <?= e($room['room_number']) ?></p>
                    <?php } ?>
                <?php } ?>
            </main>
        </noscript>
    <?php } ?>
    <script>
        window.__APP_PROPS__ = <?= json_encode($pageProps ?? ['page' => $page ?? 'home'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    </script>
</body>
</html>
