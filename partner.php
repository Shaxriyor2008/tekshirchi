<?php require __DIR__ . '/lib.php'; require __DIR__ . '/partials.php'; global $CFG; head('Hamkorlar uchun API'); $b = $CFG['site_url'] . '/api/v1'; ?>
<div class="glass card box"><h2>Hamkorlar (B2B) uchun API</h2><p style="color:var(--mu);margin:10px 0">Universitet, jurnal va platformalar hujjatni to'g'ridan-to'g'ri yuboradi: natija, QR-kodli sertifikat va tekshiruv havolasi JSON ko'rinishida qaytadi. Kalitni <a href="cabinet.php">kabinetda</a> yarating, balansni to'ldiring. Narx: oddiy <?= som(setting('price_oddiy')) ?>, professional <?= som(setting('price_prof')) ?> (hamkor foizi: <?= e(setting('b2b_pct', '0')) ?>%).</p>
<h3>Autentifikatsiya</h3><p>Har so'rovda <code>X-API-Key</code> sarlavhasi. Kalitni faqat serverda saqlang.</p>
<h3>Hujjat yuborish</h3><pre style="overflow:auto;padding:12px;border-radius:12px;background:rgba(127,127,127,.15)">curl -X POST <?= e($b) ?>/check/ \
  -H "X-API-Key: pk_live_...sk_live_..." \
  -F "check_type=standard" -F "title=Diplom ishi" \
  -F "author=Aliyev Vali" -F "file=@diplom.docx"
# check_type: standard (oddiy) | professional
# kod uchun: -F "kind=code"</pre>
<h3>Javob</h3><pre style="overflow:auto;padding:12px;border-radius:12px;background:rgba(127,127,127,.15)">{"success":true,"data":{"code":"a1b2c3d4e5f6","status":"success","price":5000,
 "result":{"res":{"originality":87.6,"plagiarism":7.4,"citation":5,"ai":4.2}},
 "result_url":"...","certificate_url":"...","verify_url":"..."}}</pre>
<h3>Boshqa endpointlar</h3><p><code>GET <?= e($b) ?>/balance/</code> balans va narxlar. <code>GET <?= e($b) ?>/result/?code=...</code> natija.</p>
<h3>Xatolar</h3><p>400 so'rov noto'g'ri, 401 kalit xato, 402 balans yetmaydi, 422 hujjat juda katta, 429 juda tez, 502 tekshiruv bajarilmadi (pul qaytariladi).</p></div><?php foot();
