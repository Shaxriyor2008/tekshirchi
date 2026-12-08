<?php require __DIR__ . '/lib.php'; require __DIR__ . '/partials.php';
$c = q("SELECT * FROM checks WHERE code=? AND status='done'", [preg_replace('/[^a-f0-9]/', '', (string)($_GET['code'] ?? ''))])->fetch();
head('Sertifikatni tekshirish'); ?>
<div class="glass card box"><?php if ($c): ?><h2 style="color:var(--ok)"><?= icon('check') ?> Sertifikat haqiqiy</h2>
<table><tr><td>Muallif</td><td><?= e($c['author'] ?: '-') ?></td></tr><tr><td>Mavzu</td><td><?= e($c['title'] ?: '-') ?></td></tr><tr><td>Sana</td><td><?= e(substr($c['done_at'], 0, 16)) ?></td></tr>
<tr><td>Originallik</td><td><b><?= e($c['originality']) ?>%</b></td></tr><tr><td>O'zlashtirish</td><td><?= e($c['plagiarism']) ?>%</td></tr><tr><td>Iqtibos</td><td><?= e($c['citation']) ?>%</td></tr></table>
<?php else: ?><h2 style="color:var(--er)">Sertifikat topilmadi</h2><p>Kod noto'g'ri yoki sertifikat mavjud emas.</p><?php endif; ?></div><?php foot();
