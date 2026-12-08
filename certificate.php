<?php require __DIR__ . '/lib.php'; global $CFG;
$c = q("SELECT * FROM checks WHERE code=? AND status='done'", [preg_replace('/[^a-f0-9]/', '', (string)($_GET['code'] ?? ''))])->fetch();
if (!$c) { http_response_code(404); exit('Sertifikat topilmadi'); }
$url = $CFG['site_url'] . '/verify.php?code=' . $c['code']; ?>
<!doctype html><html lang="uz"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sertifikat <?= e($c['code']) ?></title>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<style>@page{size:A4 landscape;margin:0}body{margin:0;background:#e5e7eb;font-family:system-ui,sans-serif;color:#0f172a}
.cert{width:297mm;max-width:100%;aspect-ratio:297/210;margin:12px auto;background:#fffdf8;position:relative;border:14px solid transparent;border-image:linear-gradient(135deg,#f97316,#1d4ed8) 1;padding:7%;box-sizing:border-box;overflow:hidden}
.cert:before{content:"";position:absolute;inset:0;background:radial-gradient(circle at 90% 10%,rgba(249,115,22,.12),transparent 40%),radial-gradient(circle at 5% 95%,rgba(37,99,235,.12),transparent 40%)}
.in{position:relative}.h{display:flex;align-items:center;gap:14px}.h img{width:70px}.h b{font-size:28px}h1{text-align:center;font-size:clamp(20px,3.6vw,38px);margin:14px 0 4px;letter-spacing:.1em;color:#1d4ed8}h2{text-align:center;font-size:clamp(18px,2.8vw,30px);margin:0 0 18px}
table{width:100%;border-collapse:collapse;font-size:clamp(11px,1.6vw,17px)}td{padding:6px 8px;border-bottom:1px solid #e2e8f0}td:first-child{color:#2563eb;width:30%}
.f{display:flex;justify-content:space-between;align-items:flex-end;margin-top:14px;font-size:12px;color:#64748b}.big{font-size:clamp(16px,2.4vw,26px);font-weight:800;color:#059669}
.no{text-align:center;margin:10px}@media print{.no{display:none}body{background:#fff}.cert{margin:0;width:100%}}</style></head><body>
<div class="no"><button onclick="print()" style="padding:10px 22px;border:0;border-radius:99px;background:#f97316;font-weight:700;cursor:pointer">PDF sifatida saqlash / chop etish</button></div>
<div class="cert"><div class="in"><div class="h"><img src="assets/logo.png" alt=""><b>Tekshirchi.uz</b></div>
<h1>SERTIFIKAT</h1><h2><?= e($c['author'] ?: 'Muallif ko‘rsatilmagan') ?></h2>
<table><tr><td>Ish turi</td><td><?= e($c['doctype'] ?: ($c['kind'] === 'code' ? 'Dasturiy kod' : 'Hujjat')) ?></td></tr><tr><td>Mavzu</td><td><?= e($c['title'] ?: '-') ?></td></tr>
<tr><td>Tekshiruv sanasi</td><td><?= e(substr($c['done_at'], 0, 16)) ?></td></tr><tr><td>Rejim</td><td><?= $c['mode'] === 'prof' ? 'Professional' : 'Oddiy' ?></td></tr>
<tr><td>Iqtibos</td><td><?= e($c['citation']) ?>%</td></tr><tr><td>O'zlashtirish</td><td><?= e($c['plagiarism']) ?>%</td></tr><?php if ($c['kind'] === 'text'): ?><tr><td>AI ehtimoli (taxminiy)</td><td><?= e($c['ai']) ?>%</td></tr><?php endif; ?>
<tr><td><b>Originallik</b></td><td class="big"><?= e($c['originality']) ?>%</td></tr></table>
<div class="f"><div>Sertifikat raqami: <b><?= e(strtoupper($c['code'])) ?></b><br>Haqiqiyligini tekshirish: <?= e($url) ?></div><div id="qr"></div></div></div></div>
<script>new QRCode(document.getElementById('qr'),{text:<?= json_encode($url) ?>,width:100,height:100})</script></body></html>
