<?= $this->extend(config('Auth')->views['layout']) ?>

<?= $this->section('title') ?><?= lang('Auth.checkYourEmail') ?><?= $this->endSection() ?>

<?= $this->section('main') ?>
<div class="text-center">
    <div class="text-success mb-3" aria-hidden="true">
        <i class="bi bi-envelope-check display-5"></i>
    </div>
    <h1 class="h4 mb-3"><?= lang('Auth.checkYourEmail') ?></h1>
    <p class="text-body-secondary mb-4">
        <?= lang('Auth.magicLinkDetails', [setting('Auth.magicLinkLifetime') / 60]) ?>
    </p>
    <p class="small text-body-secondary mb-4">If it doesn’t arrive shortly, check your spam folder.</p>
    <a class="btn btn-outline-primary" href="<?= url_to('login') ?>"><?= lang('Auth.backToLogin') ?></a>
</div>
<?= $this->endSection() ?>
