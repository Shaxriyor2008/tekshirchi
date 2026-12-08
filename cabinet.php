<?php require __DIR__ . '/lib.php'; require __DIR__ . '/partials.php'; $u = user();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['a'] ?? '') === 'promo') {
    csrf_check();
    $p = q("SELECT * FROM promos WHERE code=? AND kind='bal' AND active=1 AND (uses_left IS NULL OR uses_left>0)", [mb_strtoupper(trim((string)$_POST['code']))])->fetch();
    $used = $p ? q("SELECT 1 FROM payments WHERE user_id=? AND purpose=?", [$u['id'], 'promo:' . $p['code']])->fetch() : true;
    if ($p && !$used) { q("INSERT INTO payments(user_id,amount,credit,purpose,status,created,paid_at) VALUES(?,?,?,?, 'paid',NOW(),NOW())", [$u['id'], 0, $p['value'], 'promo:' . $p['code']]);
        q("UPDATE users SET balance=balance+? WHERE id=?", [$p['value'], $u['id']]); if ($p['uses_left'] !== null) q("UPDATE promos SET uses_left=uses_left-1 WHERE code=?", [$p['code']]); }
    header('Location: cabinet.php'); exit;
}
$u = user(true); head('Kabinet');
if (!is_member($u)): ?>
<div class="glass card box" style="max-width:460px"><h2>Kabinetga kirish</h2><p style="color:var(--mu);margin:8px 0">Ro'yxatdan o'tsangiz, hozirgi tekshiruvlaringiz akkauntga biriktiriladi.</p>
<input id="nm" placeholder="Ismingiz (ro'yxatdan o'tish uchun)"><br><br><input id="em" type="email" placeholder="Email"><br><br><input id="pw" type="password" placeholder="Parol (6+ belgi)">
<div class="msg" id="er"></div><div class="row" style="margin-top:12px"><button class="btn pri" onclick="au('register')">Ro'yxatdan o'tish</button><button class="btn" onclick="au('login')">Kirish</button></div><?php if (setting('google_client')): ?><script src="https://accounts.google.com/gsi/client" async defer></script>
<div id="g_id_onload" data-client_id="<?= e(setting('google_client')) ?>" data-callback="gcb" data-auto_prompt="false"></div><div class="g_id_signin" data-type="standard" data-size="large" data-shape="pill" style="margin-top:14px"></div>
<script>async function gcb(r){const x=await api('api/google.php',{credential:r.credential});if(x.ok)location.reload();else{$('#er').textContent=x.error;$('#er').classList.add('on')}}</script><?php endif; ?>
</div>
<script>async function au(a){const r=await api('api/auth.php',{a,email:$('#em').value,pw:$('#pw').value,name:$('#nm').value});if(r.ok)location.reload();else{$('#er').textContent=r.error;$('#er').classList.add('on')}}</script>
<?php else:
$ch = q("SELECT code,title,mode,originality,plagiarism,done_at FROM checks WHERE user_id=? AND status='done' ORDER BY id DESC LIMIT 50", [$u['id']])->fetchAll();
$pm = q("SELECT id,amount,credit,paid_at FROM payments WHERE user_id=? AND status='paid' ORDER BY id DESC LIMIT 20", [$u['id']])->fetchAll();
$pk = q("SELECT * FROM packages ORDER BY sort")->fetchAll(); ?>
<div class="box wrap" style="margin-top:26px"><div class="glass card"><div class="row"><div><small style="color:var(--mu)">Balans</small><h1><?= som($u['balance']) ?></h1><small><?= e($u['email']) ?></small></div>
<button class="btn pri" onclick="startPay({kind:'topup',amount:parseInt(prompt('Summa (so\'m)','10000')||0)},()=>location.reload())"><?= icon('wallet') ?>Balansni to'ldirish</button>
<button class="btn" onclick="api('api/auth.php',{a:'logout'}).then(()=>location='index.php')">Chiqish</button></div></div>
<?php $ks = q("SELECT * FROM api_keys WHERE user_id=? AND active=1", [$u['id']])->fetchAll(); ?>
<div class="glass card" style="margin:16px 0"><h3>Telegram va API</h3><div class="row" style="margin-top:8px">
<?php if (setting('tg_user')): ?><a class="btn blue" target="_blank" rel="noopener" href="https://t.me/<?= e(setting('tg_user')) ?>?start=link_<?= e(link_code((int)$u['id'])) ?>"><?= $u['tg_id'] ? 'Telegram ulangan' : 'Telegram botga ulash' ?></a><?php endif; ?>
<button class="btn" onclick="mk()">Yangi API kalit yaratish</button></div><div id="kn" style="margin-top:10px;word-break:break-all"></div>
<table><?php foreach ($ks as $k): ?><tr><td>pk_live_<?= e($k['prefix']) ?>...</td><td><?= e($k['last_used'] ?: 'ishlatilmagan') ?></td><td><button class="btn" onclick="api('api/keygen.php',{a:'revoke',id:<?= (int)$k['id'] ?>}).then(()=>location.reload())">Bekor qilish</button></td></tr><?php endforeach; ?></table>
<small style="color:var(--mu)">Hujjatlar: <a href="partner.php">Hamkorlar uchun API</a></small></div>
<script>async function mk(){const r=await api('api/keygen.php',{a:'new'});$('#kn').innerHTML=r.ok?'<b>Kalitni hozir nusxalang, qayta ko\'rsatilmaydi:</b><br><code>'+r.key+'</code>':r.error}</script>
<div class="glass card" style="margin:16px 0"><form method="post" class="row"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="a" value="promo"><input name="code" placeholder="Promo-kod"><button class="btn blue">Qo'llash</button></form></div>
<div class="grid3"><?php foreach ($pk as $p): ?><div class="glass tier"><h3><?= e($p['name']) ?></h3><div class="pr"><?= som($p['price']) ?></div><ul><li>Balansga: <?= som($p['price'] + $p['bonus']) ?></li></ul><button class="btn pri" onclick="startPay({kind:'package',id:<?= (int)$p['id'] ?>},()=>location.reload())">Sotib olish</button></div><?php endforeach; ?></div>
<div class="glass card" style="margin:16px 0"><h3>Tekshiruvlarim</h3><table><?php foreach ($ch as $x): ?><tr><td><a href="result.php?code=<?= e($x['code']) ?>"><?= e($x['title'] ?: 'Hujjat') ?></a></td><td><?= e($x['originality']) ?>%</td><td><?= e(substr($x['done_at'], 0, 10)) ?></td><td><a href="certificate.php?code=<?= e($x['code']) ?>" target="_blank">Sertifikat</a></td></tr><?php endforeach; ?></table></div>
<div class="glass card"><h3>To'lovlar</h3><table><?php foreach ($pm as $x): ?><tr><td>TK<?= (int)$x['id'] ?></td><td><?= som($x['credit']) ?></td><td><?= e($x['paid_at']) ?></td><td><a href="receipt.php?pid=<?= (int)$x['id'] ?>" target="_blank">Chek</a></td></tr><?php endforeach; ?></table></div></div>
<?php endif; foot();
