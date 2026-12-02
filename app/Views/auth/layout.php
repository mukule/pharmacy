<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0F172A">
    <title><?= $this->renderSection('title') ?: 'Sign in' ?> · MyHesabu Pharmacy</title>
    <link rel="manifest" href="<?= base_url('manifest.webmanifest') ?>">
    <link rel="apple-touch-icon" href="<?= base_url('assets/icons/myhesabu-icon-192.png') ?>">
    <link rel="icon" href="<?= base_url('favicon.ico') ?>?v=<?= filemtime(FCPATH . 'favicon.ico') ?>" type="image/x-icon">
    <link rel="icon" href="<?= base_url('assets/img/myhesabu-favicon.svg') ?>?v=<?= filemtime(FCPATH . 'assets/img/myhesabu-favicon.svg') ?>" type="image/svg+xml">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/app.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/app.css') ?>" rel="stylesheet">
</head>
<body class="bg-auth">
<main class="container auth-main d-flex flex-column justify-content-center align-items-center min-vh-100 py-4">
    <div class="card auth-card">
        <div class="card-body">
            <div class="brand-lockup auth-brand" aria-label="myhesabu pharmacy">
                <img class="brand-mark" src="<?= base_url('assets/img/myhesabu-favicon.svg') ?>" alt="">
                <span class="brand-type">
                    <span class="brand-name">myhesabu</span>
                    <span class="brand-product">pharmacy</span>
                </span>
            </div>
            <?= $this->renderSection('main') ?>
        </div>
    </div>
</main>
<script src="<?= base_url('assets/js/app.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/app.js') ?>"></script>
</body>
</html>
