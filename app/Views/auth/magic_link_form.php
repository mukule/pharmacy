<?= $this->extend(config('Auth')->views['layout']) ?>

<?= $this->section('title') ?><?= lang('Auth.useMagicLink') ?><?= $this->endSection() ?>

<?= $this->section('main') ?>
<h1 class="h4 text-center mb-3"><?= lang('Auth.useMagicLink') ?></h1>
<p class="text-body-secondary text-center mb-4">Enter your email and we’ll send you a secure sign-in link.</p>

<?php if (session('error') !== null): ?>
    <div class="alert alert-danger" role="alert"><?= esc(session('error')) ?></div>
<?php elseif (session('errors') !== null): ?>
    <div class="alert alert-danger" role="alert">
        <?php if (is_array(session('errors'))): ?>
            <?php foreach (session('errors') as $error): ?>
                <?= esc($error) ?><br>
            <?php endforeach ?>
        <?php else: ?>
            <?= esc(session('errors')) ?>
        <?php endif ?>
    </div>
<?php endif ?>

<form action="<?= url_to('magic-link') ?>" method="post">
    <?= csrf_field() ?>
    <div class="mb-3">
        <input type="email" class="form-control form-control-lg" id="magic-link-email" name="email"
               aria-label="<?= esc(lang('Auth.email'), 'attr') ?>" placeholder="<?= esc(lang('Auth.email'), 'attr') ?>"
               autocomplete="email" inputmode="email" value="<?= esc(old('email', auth()->user()->email ?? '')) ?>" required autofocus>
    </div>
    <button type="submit" class="btn btn-primary btn-lg w-100"><?= lang('Auth.send') ?></button>
</form>

<p class="text-center mt-4 mb-0"><a href="<?= url_to('login') ?>"><?= lang('Auth.backToLogin') ?></a></p>
<?= $this->endSection() ?>
