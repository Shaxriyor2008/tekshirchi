<?php require __DIR__ . '/lib.php'; ?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf" content="<?= csrf() ?>">
<link rel="stylesheet" href="assets/app.css"><script src="https://telegram.org/js/telegram-web-app.js"></script><script src="assets/app.js" defer></script></head><body>
<div class="loader"><img src="assets/logo.png" alt=""></div><p style="text-align:center;margin-top:45vh">Yuklanmoqda...</p>
<script>addEventListener('load',async()=>{const t=window.Telegram&&Telegram.WebApp;if(t){t.ready();t.expand()}
const r=await api('api/tgapp.php',{init:t?t.initData:''});location.replace('index.php'+(r.ok?'':'?e=1'))})</script></body></html>
