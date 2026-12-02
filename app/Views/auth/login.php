<?= $this->extend(config('Auth')->views['layout']) ?>

<?= $this->section('title') ?>Sign in<?= $this->endSection() ?>

<?= $this->section('main') ?>
<?php if (session('error') !== null): ?>
    <div class="alert alert-danger"><?= esc(session('error')) ?></div>
<?php elseif (session('errors') !== null): ?>
    <div class="alert alert-danger">
        <?php foreach ((array) session('errors') as $error): ?><?= esc($error) ?><br><?php endforeach ?>
    </div>
<?php endif ?>
<?php if (session('message') !== null): ?>
    <div class="alert alert-success"><?= esc(session('message')) ?></div>
<?php endif ?>

<form action="<?= url_to('login') ?>" method="post">
    <?= csrf_field() ?>
    <div class="mb-3">
        <input type="text" class="form-control form-control-lg" id="identifier" name="identifier" aria-label="Email or username" placeholder="Email or username" autocomplete="username" value="<?= esc(old('identifier')) ?>" required autofocus>
    </div>
    <div class="mb-3">
        <input type="password" class="form-control form-control-lg" id="password" name="password" aria-label="Password" placeholder="Password" autocomplete="current-password" required>
    </div>
    <?php if (setting('Auth.sessionConfig')['allowRemembering']): ?>
        <div class="form-check mb-3">
            <input type="checkbox" name="remember" class="form-check-input" id="remember" <?php if (old('remember')): ?>checked<?php endif ?>>
            <label class="form-check-label" for="remember">Keep me signed in on this device</label>
        </div>
    <?php endif ?>
    <button type="submit" class="btn btn-primary btn-lg w-100">Sign in</button>

    <?php if (setting('Auth.allowMagicLinkLogins')): ?>
        <p class="text-center mt-3 mb-0 small"><a href="<?= url_to('magic-link') ?>">Forgot password? Get a sign-in link</a></p>
    <?php endif ?>
</form>
<?= $this->endSection() ?>
