<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="d-flex align-items-center mb-3">
    <h1 class="page-title">Reports</h1>
</div>

<div class="row g-3">
    <?php foreach ($reports as $key => [$name, $desc, $icon]): ?>
        <div class="col-12 col-md-6 col-xl-4">
            <a href="<?= site_url('reports/' . $key) ?>" class="card h-100 text-decoration-none text-body">
                <div class="card-body d-flex">
                    <i class="bi bi-<?= esc($icon) ?> fs-2 text-primary me-3"></i>
                    <div>
                        <div class="fw-semibold"><?= esc($name) ?></div>
                        <div class="small text-body-secondary"><?= esc($desc) ?></div>
                        <div class="small mt-1"><span class="badge text-bg-light border">Excel</span> <span class="badge text-bg-light border">PDF</span></div>
                    </div>
                </div>
            </a>
        </div>
    <?php endforeach ?>
</div>
<?= $this->endSection() ?>
