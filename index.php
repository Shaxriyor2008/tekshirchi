<?php require __DIR__ . '/lib.php'; require __DIR__ . '/partials.php'; $u = user(); head('Plagiat va AI tekshiruvi');
$types = ['Mustaqil ish', 'Kurs ishi', 'Referat', 'Maqola', 'Bitiruv malakaviy ishi', 'Magistrlik dissertatsiyasi', 'Diplom ishi', 'Tezis', 'Ilmiy maqola', 'Monografiya', 'Metodik tavsiya', 'Darslik', 'O\'quv qo\'llanma', 'Taqdimot matni', 'Esse', 'Hisobot', 'Laboratoriya ishi', 'Amaliy ish', 'Biznes reja', 'Startap loyiha', 'Ilmiy loyiha', 'Grant ariza', 'Dissertatsiya avtoreferati', 'Kitob', 'Blog maqola', 'Press-reliz', 'Reklama matni', 'Tarjima matn', 'Slayd matni', 'Boshqa'];
$langs = ['Python', 'PHP', 'JavaScript', 'TypeScript', 'HTML/CSS', 'Java', 'C', 'C++', 'C#', 'Go', 'Rust', 'Kotlin', 'Swift', 'Ruby', 'SQL', 'Dart', 'Lua', 'R', 'Bash'];
$pk = q("SELECT * FROM packages ORDER BY sort")->fetchAll(); ?>
<section class="hero"><h1>Matnni plagiatga <span style="color:var(--or)">tez</span> va <span style="color:var(--bl)">aniq</span> tekshiring</h1>
<p>Mustaqil ish, kurs ishi, maqola va dasturiy kodni Shaxa AI va platforma bazasida tahlil qiling. QR-kodli sertifikat va batafsil hisobot.</p></section>
<?= ad(1, $u) ?>
<div class="glass card box" id="form">
 <div class="row" style="margin-bottom:10px"><select id="kind" onchange="kindCh()"><option value="text">Matn / hujjat</option><option value="code">Dasturiy kod</option></select>
 <select id="doctype"><?php foreach ($types as $t) echo '<option>' . e($t) . '</option>'; ?></select>
 <select id="lang" style="display:none"><?php foreach ($langs as $t) echo '<option>' . e($t) . '</option>'; ?></select></div>
 <textarea id="text" placeholder="Matnni bu yerga kiriting (kamida 50 ta so'z) yoki quyiga faylni sudrab tashlang..." oninput="cnt()"></textarea>
 <div class="drop" id="drop" onclick="$('#file').click()"><?= icon('upload') ?><br><b id="dn">Faylni sudrab olib keling yoki bosing</b><br><small>DOCX, PDF, TXT yoki kod fayli (20 MB gacha)</small></div>
 <input type="file" id="file" hidden accept=".docx,.pdf,.txt,.py,.php,.js,.ts,.html,.css,.java,.c,.cpp,.cs,.go,.rs,.rb,.kt,.swift,.sql,.sh,.dart,.lua,.r">
 <div class="row"><input id="author" placeholder="Muallif F.I.Sh. (sertifikat uchun)"><input id="title" placeholder="Ish mavzusi"></div>
 <div class="msg" id="err"></div>
 <div class="row" style="margin-top:12px"><span id="cn2" style="color:var(--mu)">0 / 100 000 so'z</span><button class="btn pri" id="go" onclick="go()" style="margin-left:auto">Tekshirishni boshlash</button></div>
</div>
<div class="modal" id="modeM"><div class="glass"><h3>Tekshiruv rejimini tanlang</h3><p id="mi" style="color:var(--mu)"></p>
 <div class="mode" id="m1" onclick="pick('oddiy')"><span class="p" id="p1"></span><b>Oddiy</b><br><small>Platforma bazasi + Shaxa AI tanqidi (AI izlari, qoliplar, mantiqiy bo'shliqlar)</small></div>
 <div class="mode" id="m2" onclick="pick('prof')"><span class="p" id="p2"></span><b>Professional</b><br><small>Chuqur tahlil: manbalar, parafraz, faktcheking, katta hajm</small></div>
 <input id="promo" placeholder="Promo-kod (ixtiyoriy)" style="margin-top:8px"><div class="msg" id="err2"></div>
 <div class="row" style="margin-top:12px"><a class="btn" href="#tariflar" onclick="closeM('modeM')">Arzonroq olish: paketlar</a><button class="btn" onclick="closeM('modeM')">Bekor qilish</button></div></div></div>
<section class="s wrap" id="qanday"><h2 class="t">Qanday ishlaydi?</h2><div class="grid3">
 <div class="glass tier"><?= icon('upload') ?><h3>1. Yuklang</h3><ul><li>Matn, fayl yoki kod</li></ul></div>
 <div class="glass tier"><?= icon('shield') ?><h3>2. Tahlil</h3><ul><li>Plagiat, iqtibos va AI izlari</li></ul></div>
 <div class="glass tier"><?= icon('qr') ?><h3>3. Sertifikat</h3><ul><li>QR-kodli sertifikat va hisobot</li></ul></div></div></section>
<?= ad(2, $u) ?>
<section class="s wrap" id="tariflar"><h2 class="t">Tariflar</h2><div class="grid3">
 <div class="glass tier"><h3>Oddiy</h3><div class="pr"><?= som(setting('price_oddiy')) ?></div><ul><li><?= number_format((int)setting('limit_oddiy'), 0, '', ' ') ?> so'zgacha</li><li>Platforma bazasi + Shaxa AI</li></ul></div>
 <div class="glass tier hot"><h3>Professional</h3><div class="pr"><?= som(setting('price_prof')) ?></div><ul><li><?= number_format((int)setting('limit_prof'), 0, '', ' ') ?> so'zgacha</li><li>Chuqur tahlil va manbalar</li></ul></div></div>
 <h2 class="t" style="margin-top:36px">Paketlar: ko'p to'lang, ko'p tejang</h2><div class="grid3">
 <?php foreach ($pk as $p): ?><div class="glass tier"><h3><?= e($p['name']) ?></h3><div class="pr"><?= som($p['price']) ?></div><ul><li>Balansga <b><?= som($p['price'] + $p['bonus']) ?></b> tushadi</li><li>Bonus: +<?= som($p['bonus']) ?></li></ul>
 <button class="btn pri" onclick="buy(<?= (int)$p['id'] ?>)">Sotib olish</button></div><?php endforeach; ?></div>
 <p style="text-align:center;color:var(--mu);margin-top:12px">Paket olish uchun kabinetga kirish kerak. Tekshirishning o'zi ro'yxatdan o'tmasdan ishlaydi.</p></section>
<?= ad(3, $u) ?>
<script>
let CH=null,MODE=null;
function kindCh(){const c=$('#kind').value==='code';$('#lang').style.display=c?'':'none';$('#doctype').style.display=c?'none':''}
function cnt(){const w=($('#text').value.match(/\S+/g)||[]).length;$('#cn2').textContent=w.toLocaleString('ru-RU')+" / 100 000 so'z"}
const dz=$('#drop');['dragover','dragenter'].forEach(e=>dz.addEventListener(e,x=>{x.preventDefault();dz.classList.add('on')}));
['dragleave','drop'].forEach(e=>dz.addEventListener(e,x=>{x.preventDefault();dz.classList.remove('on')}));
dz.addEventListener('drop',x=>{if(x.dataTransfer.files[0]){$('#file').files=x.dataTransfer.files;fch()}});
$('#file').addEventListener('change',fch);function fch(){const f=$('#file').files[0];if(f){$('#dn').textContent=f.name;if(/\.(py|php|js|ts|java|c|cpp|cs|go|rs|rb|kt|swift|sql|sh|dart|lua|r)$/i.test(f.name)){$('#kind').value='code';kindCh()}}}
function err(id,t){const m=$(id);m.textContent=t;m.classList.toggle('on',!!t)}
async function go(){err('#err','');const fd=new FormData(),f=$('#file').files[0];
 fd.append('kind',$('#kind').value);fd.append('text',$('#text').value);fd.append('title',$('#title').value);fd.append('author',$('#author').value);
 fd.append('doctype',$('#doctype').value);fd.append('lang',$('#lang').value);if(f)fd.append('file',f);
 $('#go').disabled=true;const r=await api('api/upload.php',fd);$('#go').disabled=false;
 if(!r.ok)return err('#err',r.error);CH=r;
 $('#mi').textContent=r.words.toLocaleString('ru-RU')+" so'z/belgi topildi. Balansingiz: "+fmt(r.balance);
 for(const [k,n] of [['oddiy',1],['prof',2]]){$('#p'+n).textContent=fmt(r[k].price);$('#m'+n).classList.toggle('off',!!r[k].error);$('#m'+n).title=r[k].error||''}
 err('#err2','');openM('modeM');}
async function pick(m){MODE=m;err('#err2','');const r=await api('api/run.php',{id:CH.id,mode:m,promo:$('#promo').value});
 if(!r.ok)return err('#err2',r.error);
 if(r.need){closeM('modeM');return startPay({kind:'topup',amount:r.short},()=>pick(m))}
 location.href=r.url}
async function buy(id){startPay({kind:'package',id},()=>location.href='cabinet.php')}
</script>
<?php foot();
