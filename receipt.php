<?php require __DIR__ . '/lib.php'; require __DIR__ . '/partials.php'; $u = user();
$p = q("SELECT * FROM payments WHERE id=? AND user_id=? AND status='paid'", [(int)($_GET['pid'] ?? 0), $u['id']])->fetch();
head('To\'lov cheki'); if (!$p) echo '<div class="glass card box">Chek topilmadi.</div>'; else { ?>
<div class="glass card box" style="max-width:460px"><h2 style="color:var(--ok)"><?= icon('check') ?> To'lov muvaffaqiyatli</h2><table>
<tr><td>Chek raqami</td><td>TK<?= (int)$p['id'] ?></td></tr><tr><td>Summa</td><td><b><?= som($p['amount']) ?></b></td></tr><tr><td>Balansga tushdi</td><td><?= som($p['credit']) ?></td></tr>
<tr><td>Sana</td><td><?= e($p['paid_at']) ?></td></tr><tr><td>Karta</td><td><?= e(substr($p['card'], -4) ? '**** ' . substr($p['card'], -4) : '-') ?></td></tr></table>
<div class="row noprint" style="margin-top:14px"><button class="btn pri" onclick="print()">Chekni saqlash (PDF)</button><a class="btn" href="index.php">Bosh sahifa</a></div></div><?php } foot();
