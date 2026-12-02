<?= $this->extend('auth/layout') ?>
<?= $this->section('title') ?>Request a free demo<?= $this->endSection() ?>
<?= $this->section('main') ?>
<h1 class="h4 text-center mb-2">Request a 7-day free demo</h1>
<p class="text-body-secondary text-center mb-4">Tell us about your pharmacy. Our team will review your request and email you if approved.</p>

<?php if (session('message') !== null): ?>
    <div class="alert alert-success"><?= esc(session('message')) ?></div>
<?php elseif (session('warning') !== null): ?>
    <div class="alert alert-warning"><?= esc(session('warning')) ?></div>
<?php elseif (session('error') !== null): ?>
    <div class="alert alert-danger"><?= esc(session('error')) ?></div>
<?php endif ?>
<?php if ($errors = session('errors')): ?>
    <div class="alert alert-danger">
        <ul class="mb-0"><?php foreach ((array) $errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul>
    </div>
<?php endif ?>

<form action="<?= site_url('demo') ?>" method="post">
    <?= csrf_field() ?>
    <div aria-hidden="true" style="position:absolute;left:-10000px">
        <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
    </div>
    <div class="mb-3">
        <input class="form-control" id="pharmacy_name" name="pharmacy_name" aria-label="Pharmacy name" placeholder="Pharmacy name" value="<?= esc(old('pharmacy_name')) ?>" maxlength="150" required>
    </div>
    <div class="mb-3">
        <input class="form-control" id="contact_name" name="contact_name" aria-label="Your full name" placeholder="Your full name" value="<?= esc(old('contact_name')) ?>" maxlength="120" autocomplete="name" required>
    </div>
    <div class="mb-3">
        <input class="form-control" id="email" name="email" type="email" aria-label="Work email" placeholder="Work email" value="<?= esc(old('email')) ?>" maxlength="150" autocomplete="email" required>
    </div>
    <div class="mb-3">
        <input class="form-control" id="phone" name="phone" type="tel" aria-label="Phone" placeholder="Phone (optional)" value="<?= esc(old('phone')) ?>" maxlength="30" autocomplete="tel">
    </div>
    <div class="mb-3">
        <input class="form-control" id="branch_name" name="branch_name" aria-label="First branch name" placeholder="First branch name" value="<?= esc(old('branch_name', 'Main Branch')) ?>" maxlength="120" required>
    </div>
    <div class="mb-3">
        <input class="form-control" id="location" name="location" aria-label="Branch location" placeholder="Branch location (optional)" value="<?= esc(old('location')) ?>" maxlength="255">
    </div>
    <div class="mb-3">
        <textarea class="form-control" id="message" name="message" aria-label="Anything else we should know?" placeholder="Anything else we should know? (optional)" rows="3" maxlength="1000"><?= esc(old('message')) ?></textarea>
    </div>
    <button class="btn btn-primary btn-lg w-100" type="submit">Request demo</button>
</form>
<p class="text-center small mt-3 mb-0"><a href="<?= site_url('login') ?>">Already have an account? Sign in</a></p>
<?= $this->endSection() ?>
