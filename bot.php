<?php
// Telegram webhook. Admin panelda "Webhookni o'rnatish" tugmasi bilan ulanadi.
require __DIR__ . '/lib.php'; global $CFG;
if (!hash_equals(setting('tg_secret'), $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '')) { http_response_code(403); exit; }
$up = json_decode(file_get_contents('php://input'), true) ?: []; http_response_code(200);
function say(int $chat, string $t, array $kb = null): void { $p = ['chat_id' => $chat, 'text' => $t, 'parse_mode' => 'HTML', 'disable_web_page_preview' => true]; if ($kb) $p['reply_markup'] = ['inline_keyboard' => $kb]; tg('sendMessage', $p); }
function tg_account(array $from): array {
    $r = q("SELECT * FROM users WHERE tg_id=?", [$from['id']])->fetch(); if ($r) return $r;
    q("INSERT INTO users(token,tg_id,name,created) VALUES(?,?,?,NOW())", [bin2hex(random_bytes(20)), $from['id'], mb_substr(trim(($from['first_name'] ?? '') . ' ' . ($from['last_name'] ?? '')), 0, 100)]);
    return q("SELECT * FROM users WHERE tg_id=?", [$from['id']])->fetch();
}
function menu(): array { global $CFG; return [[['text' => 'Mini App (to\'liq oyna)', 'web_app' => ['url' => $CFG['site_url'] . '/webapp.php']]], [['text' => 'Balans', 'callback_data' => 'bal'], ['text' => "Hisobni to'ldirish", 'callback_data' => 'top']], [['text' => 'Tariflar', 'callback_data' => 'tar'], ['text' => 'Loyiha haqida', 'callback_data' => 'about']]]; }
function offer(int $chat, array $r): void {
    if (!$r['ok']) { say($chat, e($r['error'])); return; }
    $o = price_for('oddiy', $r['words']); $p = price_for('prof', $r['words']);
    $kb = []; if (!$o['error']) $kb[] = [['text' => 'Oddiy: ' . som($o['price']), 'callback_data' => 'm:oddiy:' . $r['id']]];
    if (!$p['error']) $kb[] = [['text' => 'Professional: ' . som($p['price']), 'callback_data' => 'm:prof:' . $r['id']]];
    say($chat, "Hujjat qabul qilindi: <b>{$r['words']}</b> so'z.\nRejimni tanlang:" . ($o['error'] ? "\n" . e($o['error']) : ''), $kb ?: null);
}
function run_mode(int $chat, array $u, int $cid, string $mode): void {
    $c = q("SELECT * FROM checks WHERE id=? AND user_id=?", [$cid, $u['id']])->fetch(); if (!$c) { say($chat, 'Hujjat topilmadi'); return; }
    say($chat, 'Tekshirilmoqda, bir oz kuting...'); $r = do_run($u, $c, $mode);
    if (!empty($r['need'])) {
        $pay = make_payment((int)$u['id'], 'topup', (int)$r['short'], (int)$r['short'], "tg:$chat:$cid:$mode");
        if (!$pay['ok']) { say($chat, e($pay['error'])); return; }
        say($chat, "Balansingiz yetmaydi (narx " . som($r['price']) . ", balans " . som($r['balance']) . ").\n\nQuyidagi kartaga aynan <b>" . som($pay['amount']) . "</b> o'tkazing:\n<code>" . e(chunk_split($pay['card'], 4, ' ')) . "</code>\nMuddat: 5 daqiqa. To'lov tushgach tekshiruv avtomatik boshlanadi.", [[['text' => "To'lovni tekshirish", 'callback_data' => 'pc:' . $pay['pid']]]]);
        return;
    }
    tg_deliver($chat, $r);
}
if (isset($up['callback_query'])) {
    $cb = $up['callback_query']; $chat = (int)$cb['message']['chat']['id']; $u = tg_account($cb['from']); $d = $cb['data']; tg('answerCallbackQuery', ['callback_query_id' => $cb['id']]);
    if (preg_match('/^m:(oddiy|prof):(\d+)$/', $d, $m)) run_mode($chat, $u, (int)$m[2], $m[1]);
    elseif (preg_match('/^pc:(\d+)$/', $d, $m)) { $p = q("SELECT * FROM payments WHERE id=? AND user_id=?", [$m[1], $u['id']])->fetch();
        if ($p) { $st = sync_payment($p); say($chat, $st === 'paid' ? "To'lov qabul qilindi." : ($st === 'cancel' ? "To'lov bekor qilindi." : "To'lov hali tushmadi. Birozdan keyin qayta bosing.")); } }
    elseif (preg_match('/^t:(\d+)$/', $d, $m)) { $pay = make_payment((int)$u['id'], 'topup', (int)$m[1], (int)$m[1]); say($chat, $pay['ok'] ? "Kartaga aynan <b>" . som($pay['amount']) . "</b> o'tkazing:\n<code>" . e(chunk_split($pay['card'], 4, ' ')) . "</code>" : e($pay['error']), $pay['ok'] ? [[['text' => "To'lovni tekshirish", 'callback_data' => 'pc:' . $pay['pid']]]] : null); }
    elseif ($d === 'bal') say($chat, 'Balans: <b>' . som(user_bal($u)) . '</b>');
    elseif ($d === 'top') say($chat, "Qancha to'ldirasiz?", [[['text' => '10 000', 'callback_data' => 't:10000'], ['text' => '30 000', 'callback_data' => 't:30000']], [['text' => '50 000', 'callback_data' => 't:50000'], ['text' => '90 000', 'callback_data' => 't:90000']]]);
    elseif ($d === 'tar') say($chat, "<b>Tariflar</b>\nOddiy: " . som(setting('price_oddiy')) . " (" . setting('limit_oddiy') . " so'zgacha)\nProfessional: " . som(setting('price_prof')) . " (" . setting('limit_prof') . " so'zgacha)\nPaketlar chegirmali: saytdagi kabinetda.");
    elseif ($d === 'about') say($chat, "<b>Tekshirchi.uz</b>: plagiat va AI tekshiruvi.\nDizayner va dasturchi: <b>Abdulpattoyev Shahriyor</b>\nTelegram: @KIBERXAVFSIZLIK\nInstagram: @Abdulpattoyev_Official");
    exit;
}
function user_bal(array $u): int { return (int)q("SELECT balance FROM users WHERE id=?", [$u['id']])->fetchColumn(); }
$msg = $up['message'] ?? null; if (!$msg) exit; $chat = (int)$msg['chat']['id']; $u = tg_account($msg['from']);
if ($u['banned']) { say($chat, 'Akkaunt bloklangan'); exit; }
$text = trim((string)($msg['text'] ?? ''));
if (strpos($text, '/start') === 0) {
    $arg = trim(substr($text, 6));
    if (preg_match('/^link_(\d+)_([a-f0-9]{10})$/', $arg, $m) && hash_equals(link_code((int)$m[1]), $m[1] . '_' . $m[2])) {   // saytdagi akkauntga ulash
        $site = q("SELECT * FROM users WHERE id=?", [$m[1]])->fetch();
        if ($site && (int)$site['id'] !== (int)$u['id']) { q("UPDATE users SET tg_id=NULL WHERE id=?", [$u['id']]); merge_guest((int)$u['id'], (int)$site['id']); q("UPDATE users SET tg_id=? WHERE id=?", [$msg['from']['id'], $site['id']]); say($chat, "Telegram saytdagi akkauntingizga ulandi."); }
    }
    say($chat, "Salom, <b>" . e($msg['from']['first_name'] ?? '') . "</b>! Men Tekshirchi.uz botiman.\nMatn yuboring yoki DOCX, PDF, TXT, kod faylini tashlang: plagiat va AI izlarini tekshiraman.\nBalansingiz: <b>" . som(user_bal($u)) . "</b>", menu()); exit;
}
if (preg_match('#^/promo\s+(\S+)#u', $text, $m)) { say($chat, e(redeem_promo((int)$u['id'], $m[1]))); exit; }
if ($text === '/balans') { say($chat, 'Balans: <b>' . som(user_bal($u)) . '</b>'); exit; }
if ($text === '/yordam') { say($chat, "Savolingizni yozing, yordamchi javob beradi."); exit; }
if (isset($msg['document'])) {
    $d = $msg['document']; $ext = strtolower(pathinfo((string)($d['file_name'] ?? ''), PATHINFO_EXTENSION));
    if (!in_array($ext, array_merge(['txt', 'docx', 'pdf'], CODE_EXT), true)) { say($chat, "Format qo'llanmaydi. DOCX, PDF, TXT yoki kod fayli yuboring."); exit; }
    if (($d['file_size'] ?? 0) > 19 * 1024 * 1024) { say($chat, "Fayl 20 MB dan kichik bo'lsin."); exit; }
    $fi = tg('getFile', ['file_id' => $d['file_id']]); $path = $fi['result']['file_path'] ?? '';
    $tmp = tempnam(sys_get_temp_dir(), 'tg'); $ch = curl_init('https://api.telegram.org/file/bot' . setting('tg_token') . '/' . $path); $fh = fopen($tmp, 'w');
    curl_setopt_array($ch, [CURLOPT_FILE => $fh, CURLOPT_TIMEOUT => 60]); curl_exec($ch); curl_close($ch); fclose($fh);
    $t = trim(extract_text($tmp, $ext)); unlink($tmp);
    if (mb_strlen($t) < 20) { say($chat, "Fayldan matn o'qilmadi (skaner qilingan PDF bo'lishi mumkin)."); exit; }
    offer($chat, new_check((int)$u['id'], in_array($ext, CODE_EXT, true) ? 'code' : 'text', $t, ['title' => pathinfo((string)$d['file_name'], PATHINFO_FILENAME), 'author' => $u['name'] ?? '', 'doctype' => 'Hujjat'])); exit;
}
if ($text !== '') {
    if (count(norm($text)) >= 50) { offer($chat, new_check((int)$u['id'], 'text', $text, ['author' => $u['name'] ?? ''])); exit; }
    $ans = support_reply((int)$u['id'], $text); if ($ans !== '') say($chat, e($ans));
}
