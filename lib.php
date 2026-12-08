<?php
declare(strict_types=1);
$CFG = require __DIR__ . '/config.php';
mb_internal_encoding('UTF-8');
date_default_timezone_set('Asia/Tashkent');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();

/* ---------- Baza ---------- */
function db(): PDO {
    static $p; global $CFG;
    if (!$p) {
        $d = $CFG['db'];
        $p = new PDO("mysql:host={$d['host']};dbname={$d['name']};charset=utf8mb4", $d['user'], $d['pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $p->exec("SET time_zone='+05:00'");
    }
    return $p;
}
function q(string $sql, array $a = []): PDOStatement { $s = db()->prepare($sql); $s->execute($a); return $s; }
function setting(string $k, string $def = ''): string {
    static $c;
    if ($c === null) { $c = []; foreach (q("SELECT k,v FROM settings") as $r) $c[$r['k']] = $r['v']; }
    return $c[$k] ?? $def;
}
function set_setting(string $k, string $v): void { q("REPLACE INTO settings(k,v) VALUES(?,?)", [$k, $v]); }

/* ---------- Yordamchilar ---------- */
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function som($n): string { return number_format((float)$n, 0, '.', ' ') . " so'm"; }
function json_out($d, int $code = 200): void {
    http_response_code($code); header('Content-Type: application/json; charset=utf-8');
    echo json_encode($d, JSON_UNESCAPED_UNICODE); exit;
}
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function csrf_check(): void {
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    if (!hash_equals(csrf(), (string)$t)) json_out(['ok' => false, 'error' => "Sessiya eskirdi. Sahifani yangilang."], 419);
}
function rate_limit(string $key, int $max, int $sec): void {
    $f = sys_get_temp_dir() . '/tk_rl_' . md5($key . ($_SERVER['REMOTE_ADDR'] ?? ''));
    $now = time(); $h = is_file($f) ? array_filter(array_map('intval', explode(',', (string)file_get_contents($f))), fn($t) => $t > $now - $sec) : [];
    if (count($h) >= $max) json_out(['ok' => false, 'error' => "Juda ko'p so'rov. Birozdan keyin urinib ko'ring."], 429);
    $h[] = $now; file_put_contents($f, implode(',', $h));
}

/* ---------- Foydalanuvchi (mehmon ham saqlanadi, keyin ro'yxatdan o'tsa biriktiriladi) ---------- */
function set_token(string $t): void {
    setcookie('tk', $t, ['expires' => time() + 31536000, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
    $_COOKIE['tk'] = $t;
}
function user(bool $fresh = false): array {
    static $u;
    if ($u && !$fresh) return $u;
    $t = $_COOKIE['tk'] ?? '';
    if (preg_match('/^[a-f0-9]{40}$/', $t)) {
        $r = q("SELECT * FROM users WHERE token=?", [$t])->fetch();
        if ($r) return $u = $r;
    }
    $t = bin2hex(random_bytes(20));
    q("INSERT INTO users(token,created) VALUES(?,NOW())", [$t]);
    set_token($t);
    return $u = q("SELECT * FROM users WHERE token=?", [$t])->fetch();
}
function is_member(array $u): bool { return !empty($u['email']); }
/** Reklama faqat ro'yxatdan o'tmagan yoki hali pul to'lamagan foydalanuvchilarga */
function show_ads(array $u): bool { return setting('ads_on') === '1' && (float)$u['paid_total'] <= 0; }
function ad(int $n, array $u): string { return show_ads($u) ? '<div class="ad">' . setting("ad$n") . '</div>' : ''; }

/* ---------- Narxlar ---------- */
function price_for(string $mode, int $words, string $promo = ''): array {
    $base = (int)setting($mode === 'prof' ? 'price_prof' : 'price_oddiy', $mode === 'prof' ? '35000' : '5000');
    $limit = (int)setting($mode === 'prof' ? 'limit_prof' : 'limit_oddiy', $mode === 'prof' ? '300000' : '12000');
    $price = $base; $err = '';
    if ($words > $limit) { $err = $mode === 'prof' ? "Hujjat {$limit} so'zdan oshdi" : "Oddiy rejim {$limit} so'zgacha. Professional tanlang."; }
    $off = 0;
    if ($promo !== '') {
        $p = q("SELECT * FROM promos WHERE code=? AND kind IN ('pct','fix') AND active=1 AND (uses_left IS NULL OR uses_left>0)", [mb_strtoupper($promo)])->fetch();
        if ($p) $off = $p['kind'] === 'pct' ? (int)round($price * min(100, $p['value']) / 100) : min($price, (int)$p['value']);
    }
    return ['base' => $base, 'price' => max(0, $price - $off), 'limit' => $limit, 'error' => $err, 'promo_ok' => $off > 0];
}

/* ---------- TolovAPI ---------- */
function tolov(string $path, array $p, string $m = 'POST'): array {
    global $CFG; $t = $CFG['tolov'];
    $p = ['shop_id' => $t['shop_id']] + $p; $url = 'https://tolovapi.uz/api/' . $path;
    $h = ['X-Shop-Key: ' . $t['shop_key']];
    $o = [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15];
    if ($m === 'GET') $url .= '?' . http_build_query($p);
    else { $o[CURLOPT_POST] = true; $o[CURLOPT_POSTFIELDS] = json_encode($p); $h[] = 'Content-Type: application/json'; }
    $o[CURLOPT_HTTPHEADER] = $h;
    $ch = curl_init($url); curl_setopt_array($ch, $o); $b = curl_exec($ch); curl_close($ch);
    return json_decode($b ?: '{}', true) ?: ['ok' => false, 'error' => 'To\'lov tizimi javob bermadi'];
}
/** To'lovni faqat BIR MARTA balansga qo'shadi */
function credit_payment(int $id): bool {
    $pdo = db(); $pdo->beginTransaction();
    $p = q("SELECT * FROM payments WHERE id=? FOR UPDATE", [$id])->fetch();
    if (!$p || $p['status'] === 'paid') { $pdo->rollBack(); return false; }
    q("UPDATE payments SET status='paid',paid_at=NOW() WHERE id=?", [$id]);
    q("UPDATE users SET balance=balance+?, paid_total=paid_total+? WHERE id=?", [$p['credit'], $p['amount'], $p['user_id']]);
    $pdo->commit(); return true;
}

/* ---------- Fayldan matn olish ---------- */
const CODE_EXT = ['py','php','js','ts','html','css','java','c','cpp','cs','go','rs','rb','kt','swift','sql','sh','dart','lua','r'];
function extract_text(string $path, string $ext): string {
    $ext = strtolower($ext);
    if ($ext === 'txt' || in_array($ext, CODE_EXT, true)) return (string)file_get_contents($path);
    if ($ext === 'docx') {
        $z = new ZipArchive; if ($z->open($path) !== true) return '';
        $x = (string)$z->getFromName('word/document.xml'); $z->close();
        $x = preg_replace(['/<\/w:p>/', '/<w:tab\/>/'], ["\n", ' '], $x);
        return html_entity_decode(strip_tags($x), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
    if ($ext === 'pdf') {
        if (function_exists('shell_exec')) { $o = @shell_exec('pdftotext -enc UTF-8 ' . escapeshellarg($path) . ' - 2>/dev/null'); if ($o && mb_strlen(trim($o)) > 20) return $o; }
        return pdf_fallback($path);
    }
    return '';
}
function pdf_fallback(string $path): string {
    $raw = (string)file_get_contents($path); $out = '';
    if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $raw, $m)) {
        foreach ($m[1] as $s) {
            $d = @gzuncompress($s); if ($d === false) $d = @gzinflate(substr($s, 2)); if ($d === false) continue;
            if (preg_match_all('/\[(.*?)\]\s*TJ|\((.*?)\)\s*Tj/s', $d, $mm)) {
                foreach ($mm[0] as $seg) { preg_match_all('/\((.*?)(?<!\\\\)\)/s', $seg, $t); $out .= implode('', $t[1]) . ' '; }
            }
        }
    }
    return stripslashes($out);
}

/* ---------- Plagiat dvigateli ---------- */
function norm(string $t): array {
    $t = mb_strtolower($t); $t = str_replace(["ʻ", "ʼ", "’", "‘", "`", "´"], "'", $t);
    preg_match_all("/[\p{L}\p{N}']+/u", $t, $m); return $m[0];
}
function code_tokens(string $t): array {
    $t = preg_replace('~/\*.*?\*/|//[^\n]*|#[^\n]*~s', ' ', $t);
    preg_match_all('/[\p{L}\p{N}_]+|[^\s\p{L}\p{N}_]/u', mb_strtolower($t), $m); return $m[0];
}
function shingles(array $w, int $n): array {
    $o = []; for ($i = 0, $c = count($w) - $n; $i <= $c; $i++) $o[crc32(implode(' ', array_slice($w, $i, $n)))] = 1;
    return array_keys($o);
}
function ai_heuristic(string $t): float {
    $s = preg_split('/(?<=[.!?])\s+/u', trim($t), -1, PREG_SPLIT_NO_EMPTY);
    if (count($s) < 5) return 0.0;
    $l = array_map(fn($x) => count(norm($x)), $s); $m = array_sum($l) / count($l); if ($m < 1) return 0.0;
    $sd = sqrt(array_sum(array_map(fn($x) => ($x - $m) ** 2, $l)) / count($l));
    $f1 = max(0, min(1, (0.55 - $sd / $m) / 0.35));
    $st = []; foreach ($s as $x) { $w = norm($x); if ($w) $st[] = $w[0]; }
    $f2 = min(1, (1 - count(array_unique($st)) / max(1, count($st))) * 1.5);
    $ph = ["xulosa qilib aytganda", "shuni ta'kidlash joizki", "muhim ahamiyat kasb etadi", "zamonaviy dunyoda", "in conclusion", "furthermore", "moreover", "it is important to note", "в заключение", "стоит отметить", "в современном мире", "таким образом"];
    $lt = mb_strtolower($t); $c = 0; foreach ($ph as $p) $c += substr_count($lt, $p);
    $f3 = min(1, $c / max(1, count($s) / 8));
    return round(100 * (0.4 * $f1 + 0.25 * $f2 + 0.35 * $f3), 1);
}
function partner_check(string $text, string $title): ?array {
    $key = setting('partner_key'); if (setting('partner_on') !== '1' || !$key) return null;
    $ch = curl_init('https://b.anti-plagiat.uz/api/external/v1/check/');
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 170,
        CURLOPT_HTTPHEADER => ['X-API-Key: ' . $key],
        CURLOPT_POSTFIELDS => ['text' => $text, 'title' => $title ?: 'Hujjat', 'check_type' => 'open']]);
    $r = json_decode((string)curl_exec($ch), true); curl_close($ch);
    return $r['data']['result'] ?? null;
}
function ai_review(array $c, array $res, string $mode): string {
    $key = setting('ai_key'); if (!$key) return '';
    $tpl = ["{{TARIF_KODI}}" => $mode === 'prof' ? 'PROF_35000' : 'ODDIY_5000', "{{TEKSHIRUV_REJIMI}}" => $mode === 'prof' ? 'PROFESSIONAL' : 'ODDIY',
        "{{QOLGAN_TEKSHIRUVLAR}}" => '-', "{{SOZ_LIMITI}}" => setting($mode === 'prof' ? 'limit_prof' : 'limit_oddiy'), "{{API_LIMIT_HOLATI}}" => 'normal',
        "{{BAZA_NATIJALARI}}" => "Platforma bazasi: o'xshashlik {$res['plag']}%, iqtibos {$res['cit']}%, AI-evristika {$res['ai']}%. Internet/davlat bazalariga ulanish: " . ($res['open'] ? 'ha' : "yo'q")];
    $sys = strtr(setting('ai_prompt'), $tpl);
    $ch = curl_init(rtrim(setting('ai_url', 'https://api.openai.com/v1'), '/') . '/chat/completions');
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 90,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $key, 'Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode(['model' => setting('ai_model', 'gpt-4o-mini'), 'temperature' => 0.3,
            'messages' => [['role' => 'system', 'content' => $sys], ['role' => 'user', 'content' => "<MATN>\n" . mb_substr($c['text'], 0, 14000) . "\n</MATN>"]]])]);
    $r = json_decode((string)curl_exec($ch), true); curl_close($ch);
    return (string)($r['choices'][0]['message']['content'] ?? '');
}
function run_check(array $c, string $mode): array {
    $code = $c['kind'] === 'code';
    $words = $code ? code_tokens($c['text']) : norm($c['text']);
    $n = $code ? 6 : 4; $sh = shingles($words, $n); $tot = max(1, count($sh));
    $hit = []; $docs = [];
    foreach (array_chunk($sh, 800) as $ch) {
        $in = implode(',', array_map('intval', $ch));
        foreach (q("SELECT s.h, s.doc_id FROM shingles s JOIN checks k ON k.id=s.doc_id WHERE s.h IN ($in) AND k.user_id<>? AND s.doc_id<>?", [$c['user_id'], $c['id']]) as $r) {
            $hit[$r['h']] = 1; $docs[$r['doc_id']][$r['h']] = 1;
        }
    }
    $plag = round(count($hit) / $tot * 100, 2);
    $open = false; $sources = [];
    if ($mode === 'prof' && !$code && ($pr = partner_check($c['text'], $c['title']))) {
        $open = true; $plag = max($plag, (float)($pr['res']['plagiarism'] ?? 0)); $sources = $pr['open_check']['sources'] ?? [];
    }
    // iqtibos: «...» yoki "..." ichidagi matn ulushi
    $cit = 0.0;
    if (!$code && preg_match_all('/«[^»]{15,}»|"[^"]{15,}"|“[^”]{15,}”/u', $c['text'], $qm)) $cit = min(15, round(mb_strlen(implode('', $qm[0])) / max(1, mb_strlen($c['text'])) * 100, 2));
    $plag = min($plag, 100 - $cit); $orig = round(max(0, 100 - $plag - $cit), 2);
    // belgilangan matn
    $units = $code ? preg_split('/\R/u', $c['text']) : preg_split('/(?<=[.!?])\s+|\R+/u', $c['text'], -1, PREG_SPLIT_NO_EMPTY);
    $html = '';
    foreach ($units as $u) {
        $us = shingles($code ? code_tokens($u) : norm($u), $n); $h = 0; foreach ($us as $x) if (isset($hit[$x])) $h++;
        $mark = $us && $h / count($us) >= 0.5; $html .= ($mark ? '<mark>' : '') . e($u) . ($mark ? '</mark>' : '') . ($code ? "\n" : ' ');
    }
    arsort($docs); $m = [];
    foreach (array_slice($docs, 0, 5, true) as $id => $hs) { $d = q("SELECT created FROM checks WHERE id=?", [$id])->fetch(); $m[] = ['pct' => round(count($hs) / $tot * 100, 1), 'date' => substr((string)($d['created'] ?? ''), 0, 10)]; }
    if ($sources) foreach (array_slice($sources, 0, 5) as $s) $m[] = ['pct' => $s['percent'] ?? 0, 'url' => $s['url'] ?? '', 'title' => $s['title'] ?? ''];
    $ai = $code ? 0.0 : ai_heuristic($c['text']);
    $res = ['orig' => $orig, 'plag' => $plag, 'cit' => $cit, 'ai' => $ai, 'marked' => $html, 'matches' => $m, 'open' => $open];
    $res['review'] = ai_review($c, $res, $mode);
    // bazani boyitish
    if (setting('enrich', '1') === '1' && count($sh) > 0) {
        foreach (array_chunk($sh, 500) as $ch) {
            $vals = implode(',', array_map(fn($h) => '(' . (int)$h . ',' . (int)$c['id'] . ')', $ch));
            db()->exec("INSERT INTO shingles(h,doc_id) VALUES $vals");
        }
    }
    return $res;
}

/* ---------- Umumiy xizmatlar (sayt, bot va API shu funksiyalardan foydalanadi) ---------- */
function make_payment(int $uid, string $kind, int $amount, int $credit, string $meta = ''): array {
    q("INSERT INTO payments(user_id,amount,credit,purpose,meta,status,created) VALUES(?,?,?,?,?, 'pending', NOW())", [$uid, $amount, $credit, $kind, $meta]);
    $pid = (int)db()->lastInsertId();
    $r = tolov('payment/create', ['amount' => $amount, 'order_id' => 'TK' . $pid]);
    if (($r['error_code'] ?? '') === 'amount_busy' && isset($r['suggested_amount']) && (int)$r['suggested_amount'] - $amount <= 100) {
        $amount = (int)$r['suggested_amount'];
        $r = tolov('payment/create', ['amount' => $amount, 'order_id' => 'TK' . $pid]);
    }
    if (empty($r['payment_id'])) { q("UPDATE payments SET status='cancel' WHERE id=?", [$pid]); return ['ok' => false, 'error' => $r['error'] ?? "To'lov yaratib bo'lmadi, birozdan keyin urinib ko'ring"]; }
    $exp = !empty($r['expires_at']) ? date('Y-m-d H:i:s', is_numeric($r['expires_at']) ? (int)$r['expires_at'] : strtotime((string)$r['expires_at'])) : date('Y-m-d H:i:s', time() + 300);
    q("UPDATE payments SET payment_id=?, amount=?, card=?, expires_at=? WHERE id=?", [$r['payment_id'], $r['amount'] ?? $amount, (string)($r['card_number'] ?? ''), $exp, $pid]);
    return ['ok' => true, 'pid' => $pid, 'card' => (string)($r['card_number'] ?? ''), 'amount' => (int)($r['amount'] ?? $amount), 'expires' => max(1, strtotime($exp) - time())];
}
/** To'lov holatini TolovAPI dan so'raydi; to'langan bo'lsa balansga qo'shadi. Qaytaradi: pending|paid|cancel */
function sync_payment(array $p): string {
    if ($p['status'] === 'paid') return 'paid';
    $r = tolov('payment/status', ['payment_id' => $p['payment_id']], 'GET'); $st = $r['status'] ?? 'pending';
    if ($st === 'paid') { if (!empty($r['test'])) return 'pending'; if (credit_payment((int)$p['id'])) after_paid((int)$p['id']); return 'paid'; }
    if ($st === 'cancel') q("UPDATE payments SET status='cancel' WHERE id=? AND status='pending'", [$p['id']]);
    return $st;
}
/** Telegramdan boshlangan to'lov to'langach tekshiruvni avtomatik davom ettiradi */
function after_paid(int $pid): void {
    $p = q("SELECT * FROM payments WHERE id=?", [$pid])->fetch();
    if (!$p || strpos((string)$p['meta'], 'tg:') !== 0) return;
    [, $chat, $cid, $mode] = array_pad(explode(':', $p['meta']), 4, '');
    $u = q("SELECT * FROM users WHERE id=?", [$p['user_id']])->fetch(); $c = q("SELECT * FROM checks WHERE id=? AND user_id=?", [(int)$cid, $p['user_id']])->fetch();
    tg('sendMessage', ['chat_id' => $chat, 'text' => "To'lov qabul qilindi: " . som($p['amount']) . ". Tekshiruv boshlandi..."]);
    if ($u && $c) tg_deliver((int)$chat, do_run($u, $c, $mode === 'prof' ? 'prof' : 'oddiy'));
}
function do_run(array $u, array $c, string $mode, string $promo = ''): array {
    if ($c['status'] === 'done') return ['ok' => true, 'url' => 'result.php?code=' . $c['code'], 'code' => $c['code']];
    $pr = price_for($mode, (int)$c['words'], $promo);
    if ($pr['error']) return ['ok' => false, 'error' => $pr['error']];
    $price = $pr['price']; $pdo = db(); $pdo->beginTransaction();
    $row = q("SELECT balance FROM users WHERE id=? FOR UPDATE", [$u['id']])->fetch();
    if ((float)$row['balance'] < $price) {
        $pdo->rollBack();
        return ['ok' => true, 'need' => true, 'short' => max((int)setting('min_topup', '1000'), $price - (int)$row['balance']), 'price' => $price, 'balance' => (int)$row['balance']];
    }
    if ($price > 0) q("UPDATE users SET balance=balance-? WHERE id=?", [$price, $u['id']]);
    if ($pr['promo_ok']) q("UPDATE promos SET uses_left=uses_left-1 WHERE code=? AND uses_left IS NOT NULL", [mb_strtoupper($promo)]);
    q("UPDATE checks SET mode=?, price=? WHERE id=?", [$mode, $price, $c['id']]);
    $pdo->commit();
    try {
        set_time_limit(240);
        $res = run_check($c, $mode);
        q("UPDATE checks SET status='done',originality=?,plagiarism=?,citation=?,ai=?,marked=?,matches=?,review=?,done_at=NOW() WHERE id=?",
          [$res['orig'], $res['plag'], $res['cit'], $res['ai'], $res['marked'], json_encode($res['matches'], JSON_UNESCAPED_UNICODE), $res['review'], $c['id']]);
    } catch (Throwable $ex) {
        q("UPDATE users SET balance=balance+? WHERE id=?", [$price, $u['id']]);
        error_log('run_check: ' . $ex->getMessage());
        return ['ok' => false, 'error' => "Tekshiruvda xatolik. Pul balansga qaytarildi, qayta urinib ko'ring."];
    }
    return ['ok' => true, 'url' => 'result.php?code=' . $c['code'], 'code' => $c['code']];
}
function new_check(int $uid, string $kind, string $text, array $meta = []): array {
    $words = $kind === 'code' ? count(code_tokens($text)) : count(norm($text));
    if ($kind === 'text' && $words < 50) return ['ok' => false, 'error' => "Kamida 50 ta so'z kerak (hozir: $words)"];
    if ($kind === 'code' && $words < 20) return ['ok' => false, 'error' => 'Kod juda qisqa'];
    $code = bin2hex(random_bytes(6));
    q("INSERT INTO checks(user_id,code,title,author,doctype,kind,lang,text,words,status,created) VALUES(?,?,?,?,?,?,?,?,?,'draft',NOW())",
      [$uid, $code, mb_substr((string)($meta['title'] ?? ''), 0, 250), mb_substr((string)($meta['author'] ?? ''), 0, 190), mb_substr((string)($meta['doctype'] ?? ''), 0, 80), $kind, mb_substr((string)($meta['lang'] ?? ''), 0, 16), $text, $words]);
    $id = (int)db()->lastInsertId();
    return ['ok' => true, 'id' => $id, 'words' => $words, 'check' => q("SELECT * FROM checks WHERE id=?", [$id])->fetch()];
}
/** Mehmon akkaunt tarixi va balansini haqiqiy akkauntga ko'chiradi */
function merge_guest(int $from, int $to): void {
    if ($from === $to) return;
    $g = q("SELECT * FROM users WHERE id=? AND email IS NULL AND google_id IS NULL", [$from])->fetch(); if (!$g) return;
    q("UPDATE checks SET user_id=? WHERE user_id=?", [$to, $from]); q("UPDATE payments SET user_id=? WHERE user_id=?", [$to, $from]);
    q("UPDATE users SET balance=balance+?, paid_total=paid_total+? WHERE id=?", [$g['balance'], $g['paid_total'], $to]); q("UPDATE users SET balance=0,paid_total=0 WHERE id=?", [$from]);
}
function user_by_id_token(int $id): void { $r = q("SELECT token FROM users WHERE id=?", [$id])->fetch(); if ($r) set_token($r['token']); }

/* ---------- Telegram ---------- */
function tg(string $method, array $p = []): array {
    $t = setting('tg_token'); if (!$t) return ['ok' => false];
    $ch = curl_init("https://api.telegram.org/bot$t/$method");
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_POSTFIELDS => json_encode($p, JSON_UNESCAPED_UNICODE)]);
    $r = json_decode((string)curl_exec($ch), true); curl_close($ch); return is_array($r) ? $r : ['ok' => false];
}
function tg_deliver(int $chat, array $r): void {
    global $CFG;
    if (empty($r['ok'])) { tg('sendMessage', ['chat_id' => $chat, 'text' => $r['error'] ?? 'Xatolik']); return; }
    $c = q("SELECT * FROM checks WHERE code=?", [$r['code']])->fetch();
    tg('sendMessage', ['chat_id' => $chat, 'parse_mode' => 'HTML', 'text' => "<b>Tekshiruv tayyor</b>\nOriginallik: <b>{$c['originality']}%</b>\nO'zlashtirish: {$c['plagiarism']}%\nIqtibos: {$c['citation']}%" . ($c['kind'] === 'text' ? "\nAI ehtimoli: {$c['ai']}%" : ''),
        'reply_markup' => ['inline_keyboard' => [[['text' => 'Batafsil natija', 'url' => $CFG['site_url'] . '/result.php?code=' . $c['code']]], [['text' => 'Sertifikat (QR, PDF)', 'url' => $CFG['site_url'] . '/certificate.php?code=' . $c['code']]]]]]);
}

/* ---------- AI yordamchi, yordam chati ---------- */
function ai_chat(string $system, array $messages): string {
    $key = setting('ai_key'); if (!$key) return '';
    $ch = curl_init(rtrim(setting('ai_url', 'https://api.openai.com/v1'), '/') . '/chat/completions');
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 40,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $key, 'Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode(['model' => setting('ai_model', 'gpt-4o-mini'), 'temperature' => 0.3, 'messages' => array_merge([['role' => 'system', 'content' => $system]], $messages)])]);
    $r = json_decode((string)curl_exec($ch), true); curl_close($ch); return trim((string)($r['choices'][0]['message']['content'] ?? ''));
}
function support_reply(int $uid, string $msg): string {
    $msg = mb_substr(trim($msg), 0, 1000);
    q("INSERT INTO support_msgs(user_id,role,msg,created) VALUES(?, 'user', ?, NOW())", [$uid, $msg]);
    q("INSERT INTO support_threads(user_id,needs_admin,updated) VALUES(?,0,NOW()) ON DUPLICATE KEY UPDATE updated=NOW()", [$uid]);
    $th = q("SELECT needs_admin FROM support_threads WHERE user_id=?", [$uid])->fetch();
    if ($th['needs_admin']) return '';   // operator allaqachon ulangan: AI aralashmaydi
    $hist = array_reverse(q("SELECT role,msg FROM support_msgs WHERE user_id=? ORDER BY id DESC LIMIT 8", [$uid])->fetchAll());
    $m = array_map(fn($h) => ['role' => $h['role'] === 'user' ? 'user' : 'assistant', 'content' => $h['msg']], $hist);
    $sys = "Sen Tekshirchi.uz saytining 24/7 yordamchisisan. O'zbek tilida (lotin) qisqa, aniq va xushmuomala javob ber. Ma'lumot: sayt matn, hujjat va dasturiy kodni plagiat hamda AI izlari uchun tekshiradi. "
        . "Oddiy rejim " . som(setting('price_oddiy')) . " (" . setting('limit_oddiy') . " so'zgacha), Professional " . som(setting('price_prof')) . " (" . setting('limit_prof') . " so'zgacha). Balans yetmasa karta orqali avtomatik to'lov yaratiladi va to'lov har 2 soniyada tekshiriladi. Paketlar kabinetda, chegirmali. Natija bilan QR-kodli sertifikat beriladi. Telegram bot ham bor. "
        . "Pul qaytarish, to'lov o'tmagani, texnik nosozlik yoki sen bila olmaydigan har qanday masalada FAQAT shu so'zni yoz: [ADMIN]. Hech narsa to'qima.";
    $ans = ai_chat($sys, $m);
    if ($ans === '' || stripos($ans, '[ADMIN]') !== false) {
        q("UPDATE support_threads SET needs_admin=1 WHERE user_id=?", [$uid]);
        $ans = "Savolingizni operatorga yo'naltirdim. Tez orada shu yerda javob olasiz.";
        if ($chat = setting('tg_admin_chat')) tg('sendMessage', ['chat_id' => $chat, 'text' => "Yordam so'rovi (user #$uid): " . mb_substr($msg, 0, 300)]);
    }
    q("INSERT INTO support_msgs(user_id,role,msg,created) VALUES(?, 'ai', ?, NOW())", [$uid, $ans]);
    return $ans;
}
function redeem_promo(int $uid, string $code): string {
    $p = q("SELECT * FROM promos WHERE code=? AND kind='bal' AND active=1 AND (uses_left IS NULL OR uses_left>0)", [mb_strtoupper(trim($code))])->fetch();
    if (!$p) return "Promo-kod topilmadi yoki muddati tugagan";
    if (q("SELECT 1 FROM payments WHERE user_id=? AND purpose=?", [$uid, 'promo:' . $p['code']])->fetch()) return "Bu promo-kod allaqachon ishlatilgan";
    q("INSERT INTO payments(user_id,amount,credit,purpose,status,created,paid_at) VALUES(?,0,?,?, 'paid',NOW(),NOW())", [$uid, $p['value'], 'promo:' . $p['code']]);
    q("UPDATE users SET balance=balance+? WHERE id=?", [$p['value'], $uid]);
    if ($p['uses_left'] !== null) q("UPDATE promos SET uses_left=uses_left-1 WHERE code=?", [$p['code']]);
    return "Balansingizga " . som($p['value']) . " qo'shildi";
}
function link_code(int $uid): string { return $uid . '_' . substr(hash_hmac('sha256', 'lnk' . $uid, setting('tg_secret')), 0, 10); }
