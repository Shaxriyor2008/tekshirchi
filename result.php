<?php require __DIR__ . '/lib.php'; require __DIR__ . '/partials.php'; $u = user();
$c = q("SELECT * FROM checks WHERE code=? AND status='done'", [preg_replace('/[^a-f0-9]/', '', (string)($_GET['code'] ?? ''))])->fetch();
if (!$c) { http_response_code(404); head('Topilmadi'); echo '<div class="glass card box">Natija topilmadi.</div>'; foot(); exit; }
head('Natija');
$col = fn($v, $inv = false) => ($inv ? $v > 50 : $v < 60) ? 'var(--er)' : ($v < 80 ? 'var(--or)' : 'var(--ok)');
$review = e($c['review']); $review = preg_replace('/^## (.+)$/m', '<h3>$1</h3>', $review); $review = preg_replace('/\*\*(.+?)\*\*/', '<b>$1</b>', $review);
$m = json_decode((string)$c['matches'], true) ?: []; ?>
<div class="box wrap" style="margin-top:26px"><h2 style="margin-bottom:4px"><?= e($c['title'] ?: 'Hujjat') ?></h2><p style="color:var(--mu)"><?= e($c['author']) ?> | <?= e($c['doctype'] ?: $c['lang']) ?> | <?= e(substr($c['done_at'], 0, 16)) ?> | <?= $c['mode'] === 'prof' ? 'Professional' : 'Oddiy' ?></p>
<div class="stats" style="margin:18px 0">
 <div class="glass"><div class="ring" style="--v:<?= $c['originality'] ?>;--c:<?= $col($c['originality']) ?>"><i><?= $c['originality'] ?>%</i></div><small>Originallik</small></div>
 <div class="glass"><div class="ring" style="--v:<?= $c['plagiarism'] ?>;--c:var(--er)"><i><?= $c['plagiarism'] ?>%</i></div><small>O'zlashtirish</small></div>
 <div class="glass"><div class="ring" style="--v:<?= $c['citation'] ?>;--c:var(--bl)"><i><?= $c['citation'] ?>%</i></div><small>Iqtibos</small></div>
 <?php if ($c['kind'] === 'text'): ?><div class="glass"><div class="ring" style="--v:<?= $c['ai'] ?>;--c:var(--or)"><i><?= $c['ai'] ?>%</i></div><small>AI ehtimoli (taxminiy)</small></div><?php endif; ?></div>
<div class="row noprint"><a class="btn pri" href="certificate.php?code=<?= $c['code'] ?>" target="_blank"><?= icon('qr') ?>Sertifikat (PDF)</a><button class="btn" onclick="print()"><?= icon('file') ?>Batafsil hisobot (PDF)</button><a class="btn" href="index.php">Yangi tekshiruv</a></div>
<?= ad(2, $u) ?>
<?php if ($m): ?><div class="glass card" style="margin:16px 0"><h3>Topilgan mosliklar</h3><table><?php foreach ($m as $x): ?><tr><td><?= isset($x['url']) ? '<a href="' . e($x['url']) . '" rel="noopener nofollow" target="_blank">' . e($x['title'] ?: $x['url']) . '</a>' : "Platforma bazasidagi ish (" . e($x['date']) . ")" ?></td><td><b><?= e($x['pct']) ?>%</b></td></tr><?php endforeach; ?></table></div><?php endif; ?>
<?php if ($review): ?><div class="glass card review" style="margin:16px 0"><h3 style="color:var(--bl)">Shaxa AI tahlili</h3><div class="doc"><?= $review ?></div></div><?php endif; ?>
<div class="glass card" style="margin:16px 0"><h3>Belgilangan matn <small style="color:var(--mu)">(qizil: ko'chirilgan joylar)</small></h3><div class="doc"><?= $c['marked'] ?></div></div>
<div class="glass card noprint" id="rate"><b>Natijani baholang</b><div class="row" style="margin-top:8px"><select id="st"><?php for ($i = 5; $i >= 1; $i--) echo "<option value=$i>" . str_repeat('★', $i) . "</option>"; ?></select><input id="cm" placeholder="Izoh (ixtiyoriy)"><button class="btn blue" onclick="rate()">Yuborish</button></div></div>
</div>
<script>async function rate(){const r=await api('api/rate.php',{code:'<?= $c['code'] ?>',stars:$('#st').value,comment:$('#cm').value});$('#rate').innerHTML=r.ok?'<b>Rahmat! Fikringiz qabul qilindi.</b>':r.error}</script>
<?php foot();
