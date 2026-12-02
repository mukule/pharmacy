<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="d-flex align-items-center justify-content-between mb-3">
  <div><h4 class="mb-0">Dashboard</h4><div class="text-body-secondary"><?= esc(nice_date(date('Y-m-d'))) ?></div></div>
</div>
<div class="row g-3 mb-3">
  <div class="col-6 col-lg-3"><div class="card card-kpi h-100"><div class="card-body"><div class="text-body-secondary">Sales today</div><h4><?= esc(money($kpis['total'])) ?></h4></div></div></div>
  <div class="col-6 col-lg-3"><div class="card card-kpi h-100"><div class="card-body"><div class="text-body-secondary">Transactions</div><h4><?= number_format($kpis['transactions']) ?></h4></div></div></div>
  <div class="col-6 col-lg-3"><div class="card card-kpi h-100"><div class="card-body"><div class="text-body-secondary">Gross profit</div><h4><?= esc(money($kpis['profit'])) ?></h4></div></div></div>
  <div class="col-6 col-lg-3"><div class="card card-kpi h-100"><div class="card-body"><div class="text-body-secondary">Discounts</div><h4><?= esc(money($kpis['discount'])) ?></h4></div></div></div>
</div>
<div class="row g-3">
  <div class="col-lg-7"><div class="card h-100"><div class="card-header">Sales - 14 days</div><div class="card-body"><canvas id="salesTrend" height="180"></canvas></div></div></div>
  <div class="col-lg-5"><div class="card h-100"><div class="card-header d-flex justify-content-between"><span>Low stock</span><a href="<?= site_url('reports/low-stock') ?>">View all</a></div><div class="list-group list-group-flush">
    <?php foreach ($lowStock as $p): ?><div class="list-group-item d-flex justify-content-between"><span><?= esc($p['name']) ?></span><strong class="text-danger"><?= (int) $p['stock'] ?> <?= esc($p['unit']) ?></strong></div><?php endforeach ?>
    <?php if ($lowStock === []): ?><div class="list-group-item text-body-secondary">No low-stock products.</div><?php endif ?>
  </div></div></div>
  <div class="col-lg-6"><div class="card"><div class="card-header d-flex justify-content-between"><span>Expired stock</span><a href="<?= site_url('stock/expiry') ?>">View expiry board</a></div><div class="list-group list-group-flush">
    <?php foreach ($expired as $b): ?><div class="list-group-item d-flex justify-content-between"><span><?= esc($b['product_name']) ?> · <?= esc($b['batch_no']) ?></span><strong class="text-danger"><?= esc(nice_date($b['expiry_date'])) ?></strong></div><?php endforeach ?>
    <?php if ($expired === []): ?><div class="list-group-item text-body-secondary">No expired stock.</div><?php endif ?>
  </div></div></div>
  <div class="col-lg-6"><div class="card"><div class="card-header">Expiring soon</div><div class="list-group list-group-flush">
    <?php foreach ($expiring as $b): ?><div class="list-group-item d-flex justify-content-between"><span><?= esc($b['product_name']) ?> · <?= esc($b['batch_no']) ?></span><strong><?= esc(nice_date($b['expiry_date'])) ?></strong></div><?php endforeach ?>
    <?php if ($expiring === []): ?><div class="list-group-item text-body-secondary">No stock expiring in the configured period.</div><?php endif ?>
  </div></div></div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
const salesTrend = <?= json_encode($trend) ?>;
new Chart(document.getElementById('salesTrend'), {type:'line',data:{labels:salesTrend.map(x=>x.date.slice(5)),datasets:[{label:'Sales (KES)',data:salesTrend.map(x=>x.total),borderColor:'#F59E0B',backgroundColor:'rgba(245,158,11,.12)',fill:true,tension:.25}]},options:{responsive:true,plugins:{legend:{display:false}}}});
</script>
<?= $this->endSection() ?>
