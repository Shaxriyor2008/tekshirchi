<?php
function icon(string $n): string {
    $p = ['upload' => '<path d="M12 16V4m0 0l-4 4m4-4l4 4M4 16v3a1 1 0 001 1h14a1 1 0 001-1v-3"/>', 'file' => '<path d="M14 3H7a2 2 0 00-2 2v14a2 2 0 002 2h10a2 2 0 002-2V8z"/><path d="M14 3v5h5"/>',
      'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>', 'qr' => '<path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h3v3m3 0v3h-6"/>',
      'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5M17.5 17.5L19 19M5 19l1.5-1.5M17.5 6.5L19 5"/>', 'moon' => '<path d="M20 14.5A8 8 0 019.5 4 8 8 0 1020 14.5z"/>',
      'wallet' => '<path d="M3 7a2 2 0 012-2h13v4M3 7v10a2 2 0 002 2h15V9H5a2 2 0 01-2-2z"/><circle cx="16.5" cy="14" r="1"/>', 'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/>',
      'code' => '<path d="M8 8l-4 4 4 4M16 8l4 4-4 4M14 5l-4 14"/>', 'check' => '<path d="M5 12l5 5 9-10"/>', 'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0116 0"/>'];
    return '<svg class="ic" viewBox="0 0 24 24">' . ($p[$n] ?? '') . '</svg>';
}
function head(string $title, string $desc = ''): void { $u = user(); ?>
<!doctype html><html lang="uz" data-theme="light"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?= e($title) ?> | Tekshirchi.uz</title><meta name="description" content="<?= e($desc ?: "Mustaqil ish, kurs ishi, maqola va kodni plagiat va AI uchun tekshiring. QR-kodli sertifikat.") ?>">
<meta name="csrf" content="<?= csrf() ?>"><meta name="theme-color" content="#f97316"><link rel="icon" href="assets/logo.png"><link rel="stylesheet" href="assets/app.css"><script src="assets/app.js" defer></script></head><body>
<div class="loader"><img src="assets/logo.png" alt=""></div>
<div class="wrap"><header class="nav"><div class="glass"><a class="brand" href="index.php"><img src="assets/logo.png" alt="">Tekshirchi.uz</a>
<nav class="links"><a class="h" href="index.php#tariflar">Tariflar</a><a class="h" href="index.php#qanday">Qanday ishlaydi</a><a class="h" href="partner.php">Hamkorlar (API)</a><?php if (setting("tg_user")): ?><a class="h" href="https://t.me/<?= e(setting("tg_user")) ?>" target="_blank" rel="noopener">Telegram bot</a><?php endif; ?>
<a href="javascript:toggleTheme()" title="Kun/Tun" class="btn" style="padding:9px"><?= icon('sun') ?></a>
<a class="btn pri" href="cabinet.php"><?= icon('user') ?><?= is_member($u) ? som($u['balance']) : 'Kabinet' ?></a></nav></div></header>
<?php }
function foot(): void { ?>
</div><div class="modal" id="payM"><div class="glass"><div id="payBody"></div><div style="text-align:right;margin-top:10px"><button class="btn" onclick="closeM('payM')">Yopish</button></div></div></div>
<?php if (setting('support_on', '1') === '1'): ?>
<style>#sb{position:fixed;right:16px;bottom:16px;z-index:40}#sp{display:none;position:fixed;right:16px;bottom:76px;z-index:40;width:min(340px,calc(100vw - 32px));height:min(430px,60vh);flex-direction:column;background:var(--bg);padding:12px}
#sp.on{display:flex}#sm{flex:1;overflow:auto;margin:8px 0;font-size:14px}#sm div{margin:6px 0;padding:8px 12px;border-radius:14px;max-width:85%;background:rgba(127,127,127,.15)}#sm .user{margin-left:auto;background:rgba(249,115,22,.25)}#sm .admin{background:rgba(37,99,235,.25)}</style>
<button class="btn pri" id="sb" onclick="sup()">Yordam 24/7</button>
<div class="glass" id="sp"><b>Yordam: AI va operator</b><div id="sm"></div><div class="row" style="flex-wrap:nowrap"><input id="si" placeholder="Savolingiz..." onkeydown="if(event.key==='Enter')ss()"><button class="btn blue" onclick="ss()">Yuborish</button></div></div>
<script>let st=null;function sup(){$('#sp').classList.toggle('on');if($('#sp').classList.contains('on')){sl();st=setInterval(sl,5000)}else clearInterval(st)}
async function sl(m){const r=await api('api/support.php',m?{a:'send',msg:m}:{});if(!r.ok)return;$('#sm').innerHTML=r.msgs.map(x=>'<div class="'+x.role+'">'+x.msg.replace(/[&<>]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;'}[c]))+'</div>').join('')||'<div>Savolingizni yozing. Avval AI javob beradi, hal qila olmasa operator ulanadi.</div>';$('#sm').scrollTop=1e9}
async function ss(){const v=$('#si').value.trim();if(!v)return;$('#si').value='';await sl(v)}</script><?php endif; ?>
<footer class="wrap"><div class="glass"><div><b>Tekshirchi.uz</b><br>Akademik halollik platformasi.<br>Originallikni tasdiqlang, ishonch bilan yuboring.</div>
<div>Dizayner va dasturchi: <b>Abdulpattoyev Shahriyor</b><br>Telegram: @KIBERXAVFSIZLIK<br>Instagram: @Abdulpattoyev_Official</div><div>&copy; <?= date('Y') ?> Tekshirchi.uz</div></div></footer></body></html>
<?php }
