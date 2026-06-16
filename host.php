<?php
$pageTitle = 'Host';
$compactHeader = true;
include __DIR__ . '/includes/header.php';
$pin = htmlspecialchars($_GET['pin'] ?? '');
if (!$pin) { echo '<div class="alert alert-danger">Missing PIN</div>'; include __DIR__ . '/includes/footer.php'; exit; }
?>

<script>document.body.classList.add('host-mode');</script>

<style>
@import url('https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,600;9..40,700;9..40,800;9..40,900&family=DM+Mono:wght@400;500;600&display=swap');

body.host-mode { background:#0b0f1a !important; color:#e2e8f0; font-family:'DM Sans',system-ui,sans-serif; }
body.host-mode header, body.host-mode .site-header, body.host-mode .navbar,
body.host-mode footer, body.host-mode .site-footer { display:none !important; }
body.host-mode main, body.host-mode .content,
body.host-mode .container, body.host-mode .container-fluid {
  max-width:none !important; padding:0 !important; margin:0 !important;
}
*, *::before, *::after { box-sizing:border-box; }

.host-shell {
  min-height:100svh; display:flex; flex-direction:column;
  padding:18px 20px 24px; gap:14px; max-width:1400px; margin:0 auto;
}

/* Top bar */
.host-topbar { display:flex; align-items:center; justify-content:space-between; gap:14px; flex-wrap:wrap; }
.host-brand { display:flex; align-items:center; gap:12px; }
.host-logo { height:34px; width:auto; opacity:.92; }
.host-title { font-size:12px; font-weight:800; letter-spacing:.18em; text-transform:uppercase; color:rgba(148,163,184,.55); }
.host-pin-wrap { display:flex; align-items:center; gap:10px; }
.host-pin-label { font-size:11px; font-weight:700; letter-spacing:.14em; text-transform:uppercase; color:rgba(148,163,184,.45); }
.host-pin { font-family:'DM Mono',monospace; font-size:22px; font-weight:600; letter-spacing:.18em; color:#f8fafc; background:rgba(255,255,255,.07); border:1px solid rgba(255,255,255,.12); border-radius:10px; padding:6px 14px; }

.host-state-pill { display:inline-flex; align-items:center; gap:6px; padding:6px 14px; border-radius:999px; font-size:11px; font-weight:900; letter-spacing:.12em; text-transform:uppercase; border:1px solid transparent; transition:all .2s; }
.host-state-pill::before { content:''; width:7px; height:7px; border-radius:50%; background:currentColor; animation:blink 1.4s ease-in-out infinite; }
@keyframes blink { 0%,100%{opacity:1} 50%{opacity:.3} }
.pill-lobby    { background:rgba(59,130,246,.15);  color:#60a5fa;  border-color:rgba(59,130,246,.25); }
.pill-starting { background:rgba(168,85,247,.15);  color:#c084fc;  border-color:rgba(168,85,247,.25); }
.pill-question { background:rgba(234,179,8,.15);   color:#fbbf24;  border-color:rgba(234,179,8,.25); }
.pill-reveal   { background:rgba(249,115,22,.15);  color:#fb923c;  border-color:rgba(249,115,22,.25); }
.pill-ended    { background:rgba(100,116,139,.15); color:#94a3b8;  border-color:rgba(100,116,139,.25); }
.pill-default  { background:rgba(100,116,139,.15); color:#94a3b8;  border-color:rgba(100,116,139,.25); }

/* Stats */
.host-stats { display:flex; gap:10px; flex-wrap:wrap; }
.host-stat { flex:1; min-width:80px; padding:10px 14px; border-radius:14px; background:rgba(255,255,255,.04); border:1px solid rgba(255,255,255,.07); }
.host-stat-val { font-size:24px; font-weight:900; font-family:'DM Mono',monospace; color:#f1f5f9; }
.host-stat-lbl { font-size:10px; font-weight:800; letter-spacing:.12em; text-transform:uppercase; color:rgba(148,163,184,.45); margin-top:2px; }

/* Grid */
.host-grid { flex:1; display:grid; grid-template-columns:1fr 300px; grid-template-rows:1fr auto; gap:14px; }

/* Question card */
.host-q-card { background:rgba(255,255,255,.04); border:1px solid rgba(255,255,255,.08); border-radius:20px; padding:22px 24px; display:flex; flex-direction:column; gap:14px; grid-row:1; grid-column:1; }
.host-q-meta { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
.host-q-num { font-size:11px; font-weight:800; letter-spacing:.14em; text-transform:uppercase; color:rgba(148,163,184,.45); }
.host-timer-ring { display:inline-flex; align-items:center; gap:6px; padding:4px 12px; border-radius:999px; background:rgba(251,191,36,.12); border:1px solid rgba(251,191,36,.20); color:#fbbf24; font-family:'DM Mono',monospace; font-size:15px; font-weight:600; }
.host-q-text { font-size:clamp(20px,2.4vw,34px); font-weight:900; line-height:1.2; color:#f1f5f9; }
.host-waiting { font-size:17px; font-weight:700; color:rgba(148,163,184,.40); font-style:italic; }
.host-timer-bar-wrap { height:5px; border-radius:999px; background:rgba(255,255,255,.08); overflow:hidden; }
.host-timer-bar { height:100%; border-radius:999px; background:linear-gradient(90deg,#6366f1,#a78bfa); transition:width .35s linear; width:100%; }
.host-opts { display:grid; grid-template-columns:1fr 1fr; gap:8px; }
.host-opt { display:flex; align-items:center; gap:10px; padding:10px 14px; border-radius:12px; border:1px solid rgba(255,255,255,.07); background:rgba(255,255,255,.04); font-size:14px; font-weight:700; color:#94a3b8; }
.host-opt.correct { border-color:rgba(34,197,94,.40); background:rgba(34,197,94,.10); color:#4ade80; }
.opt-letter { width:28px; height:28px; border-radius:8px; display:grid; place-items:center; font-size:12px; font-weight:900; flex:0 0 auto; color:#fff; }
.opt-a{background:#ef4444}.opt-b{background:#3b82f6}.opt-c{background:#f59e0b}.opt-d{background:#22c55e}

/* Controls */
.host-controls { background:rgba(255,255,255,.04); border:1px solid rgba(255,255,255,.08); border-radius:20px; padding:18px; display:flex; flex-direction:column; gap:10px; grid-row:2; grid-column:1; }
.host-controls-label { font-size:10px; font-weight:900; letter-spacing:.18em; text-transform:uppercase; color:rgba(148,163,184,.40); }
.host-btn-grid { display:grid; grid-template-columns:1fr 1fr 1fr; gap:8px; }
.hbtn { display:inline-flex; align-items:center; justify-content:center; gap:7px; padding:11px 16px; border-radius:12px; border:1.5px solid transparent; font-family:'DM Sans',sans-serif; font-size:13px; font-weight:800; cursor:pointer; transition:all .12s; white-space:nowrap; }
.hbtn:hover { transform:translateY(-1px); }
.hbtn:active { transform:translateY(0); }
.hbtn:disabled { opacity:.4; cursor:default; transform:none; }
.hbtn-start { background:linear-gradient(135deg,#22c55e,#16a34a); color:#fff; box-shadow:0 4px 16px rgba(34,197,94,.28); border-color:#22c55e; }
.hbtn-next  { background:linear-gradient(135deg,#6366f1,#4f46e5); color:#fff; box-shadow:0 4px 16px rgba(99,102,241,.28); border-color:#6366f1; }
.hbtn-end   { background:rgba(239,68,68,.12); color:#f87171; border-color:rgba(239,68,68,.22); }
.hbtn-end:hover { background:rgba(239,68,68,.20); }
.host-links { display:flex; gap:7px; flex-wrap:wrap; }
.hlink { display:inline-flex; align-items:center; gap:5px; padding:7px 12px; border-radius:9px; font-size:12px; font-weight:700; text-decoration:none; background:rgba(255,255,255,.05); color:#94a3b8; border:1px solid rgba(255,255,255,.08); transition:all .12s; }
.hlink:hover { background:rgba(255,255,255,.10); color:#e2e8f0; }

/* Players */
.host-players-card { background:rgba(255,255,255,.04); border:1px solid rgba(255,255,255,.08); border-radius:20px; padding:18px; display:flex; flex-direction:column; gap:10px; grid-row:1/3; grid-column:2; overflow:hidden; max-height:calc(100svh - 180px); position:sticky; top:18px; }
.host-players-head { display:flex; align-items:center; justify-content:space-between; flex:0 0 auto; }
.host-players-title { font-size:11px; font-weight:900; letter-spacing:.14em; text-transform:uppercase; color:rgba(148,163,184,.45); }
.host-players-count { font-size:24px; font-weight:900; color:#f1f5f9; font-family:'DM Mono',monospace; }
.host-players-list { flex:1; overflow-y:auto; display:flex; flex-direction:column; gap:5px; scrollbar-width:thin; scrollbar-color:rgba(255,255,255,.10) transparent; min-height:0; }
.host-players-list::-webkit-scrollbar { width:4px; }
.host-players-list::-webkit-scrollbar-thumb { background:rgba(255,255,255,.12); border-radius:999px; }
.player-row { display:flex; align-items:center; gap:9px; padding:7px 10px; border-radius:10px; background:rgba(255,255,255,.04); border:1px solid rgba(255,255,255,.05); }
.player-rank { width:18px; font-size:10px; font-weight:800; color:rgba(148,163,184,.30); font-family:'DM Mono',monospace; flex:0 0 auto; text-align:right; }
.player-avatar { width:28px; height:28px; border-radius:8px; background:linear-gradient(135deg,#6366f1,#a78bfa); display:grid; place-items:center; font-size:11px; font-weight:900; color:#fff; flex:0 0 auto; }
.player-name { flex:1; font-size:13px; font-weight:700; color:#cbd5e1; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.player-score { font-size:12px; font-weight:800; font-family:'DM Mono',monospace; color:#818cf8; flex:0 0 auto; }

/* Toast */
.host-toast { position:fixed; bottom:24px; left:50%; transform:translateX(-50%) translateY(20px); padding:10px 20px; border-radius:999px; background:#1e293b; border:1px solid rgba(255,255,255,.12); color:#e2e8f0; font-size:13px; font-weight:700; opacity:0; pointer-events:none; transition:all .2s; z-index:999; white-space:nowrap; }
.host-toast.show { opacity:1; transform:translateX(-50%) translateY(0); }
.host-toast.ok  { border-color:rgba(34,197,94,.35); color:#4ade80; }
.host-toast.err { border-color:rgba(239,68,68,.35); color:#f87171; }

@media(max-width:900px){
  .host-grid { grid-template-columns:1fr; }
  .host-players-card { grid-row:auto; grid-column:1; max-height:260px; }
  .host-q-card,.host-controls { grid-row:auto; grid-column:1; }
}
</style>

<div class="host-shell">

  <div class="host-topbar">
    <div class="host-brand">
      <img class="host-logo" src="/assets/images/htblack.png" alt="HEAT Quiz">
      <span class="host-title">Host Panel</span>
    </div>
    <div class="host-pin-wrap">
      <span class="host-pin-label">PIN</span>
      <span class="host-pin"><?= $pin ?></span>
    </div>
    <div id="statePill" class="host-state-pill pill-default">—</div>
  </div>

  <div class="host-stats">
    <div class="host-stat"><div class="host-stat-val" id="statPlayers">—</div><div class="host-stat-lbl">Players</div></div>
    <div class="host-stat"><div class="host-stat-val" id="statAnswered">—</div><div class="host-stat-lbl">Answered</div></div>
    <div class="host-stat"><div class="host-stat-val" id="statCorrect">—</div><div class="host-stat-lbl">Correct</div></div>
    <div class="host-stat"><div class="host-stat-val" id="statTime">—</div><div class="host-stat-lbl">Time Left</div></div>
  </div>

  <div class="host-grid">

    <div class="host-q-card">
      <div class="host-q-meta">
        <span class="host-q-num" id="qNum">—</span>
        <span class="host-timer-ring" id="timerRing" style="display:none">⏱ <span id="timerVal">—</span></span>
      </div>
      <div id="qText" class="host-waiting">Waiting for session…</div>
      <div class="host-timer-bar-wrap" id="timerBarWrap" style="display:none">
        <div class="host-timer-bar" id="timerBar"></div>
      </div>
      <div id="optsWrap" class="host-opts" style="display:none"></div>
    </div>

    <div class="host-controls">
      <div class="host-controls-label">Controls</div>
      <div class="host-btn-grid">
        <button class="hbtn hbtn-start" data-action="start">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"/></svg>Start
        </button>
        <button class="hbtn hbtn-next" data-action="next">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 4 15 12 5 20 5 4"/><line x1="19" y1="5" x2="19" y2="19" stroke="currentColor" stroke-width="2.5"/></svg>Next
        </button>
        <button class="hbtn hbtn-end" data-action="end">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><rect x="4" y="4" width="16" height="16" rx="2"/></svg>End
        </button>
      </div>
      <div class="host-links">
        <a class="hlink" href="/display.php?pin=<?= $pin ?>" target="_blank">
          <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>Display
        </a>
        <a class="hlink" href="/admin/leaderboard.php?pin=<?= $pin ?>" target="_blank">
          <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>Leaderboard
        </a>
        <a class="hlink" href="/admin/sessions.php">
          <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>Admin
        </a>
      </div>
    </div>

    <div class="host-players-card">
      <div class="host-players-head">
        <span class="host-players-title">Players</span>
        <span class="host-players-count" id="playerCount">0</span>
      </div>
      <div class="host-players-list" id="playersList">
        <div style="color:rgba(148,163,184,.28);font-size:13px;padding:8px 0">No players yet…</div>
      </div>
    </div>

  </div>
</div>

<div class="host-toast" id="toast"></div>

<script>
const pin = <?= json_encode($pin) ?>;
const letters = ['A','B','C','D'];
const optColors = ['opt-a','opt-b','opt-c','opt-d'];
let lastRev='', timerEndAt=null, timerTotalMs=0, rafId=null, lastQid=null;

function escHtml(s){ return (s==null?'':String(s)).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
function showToast(msg,type='ok'){ const t=document.getElementById('toast'); t.textContent=msg; t.className='host-toast show '+type; clearTimeout(t._tid); t._tid=setTimeout(()=>t.className='host-toast',2200); }
function pillClass(s){ return {lobby:'pill-lobby',starting:'pill-starting',question:'pill-question',reveal:'pill-reveal',ended:'pill-ended'}[s]||'pill-default'; }
function pillLabel(s){ return {lobby:'LOBBY',starting:'STARTING',question:'QUESTION',reveal:'REVEAL',leaderboard:'LEADERBOARD',ended:'ENDED'}[s]||(s||'—').toUpperCase(); }
function clearRaf(){ if(rafId){cancelAnimationFrame(rafId);rafId=null;} }

function runTimer(secs){
  clearRaf();
  const wrap=document.getElementById('timerBarWrap'),bar=document.getElementById('timerBar');
  const ring=document.getElementById('timerRing'),val=document.getElementById('timerVal'),stat=document.getElementById('statTime');
  if(!Number.isFinite(secs)||secs<=0){ if(wrap)wrap.style.display='none'; if(ring)ring.style.display='none'; if(stat)stat.textContent='—'; return; }
  if(wrap)wrap.style.display='block'; if(ring)ring.style.display='inline-flex';
  const now=Date.now();
  if(!timerEndAt){ timerTotalMs=secs*1000; timerEndAt=now+timerTotalMs; }
  else { const sv=secs*1000,cv=Math.max(0,timerEndAt-now); if(Math.abs(sv-cv)>1200){timerTotalMs=sv;timerEndAt=now+sv;} }
  function tick(){
    const left=Math.max(0,timerEndAt-Date.now()),sec=Math.ceil(left/1000);
    if(val)val.textContent=sec+'s'; if(stat)stat.textContent=sec+'s';
    const pct=Math.min(100,Math.round((left/Math.max(1,timerTotalMs))*100));
    if(bar){ bar.style.width=pct+'%'; bar.style.background=pct>50?'linear-gradient(90deg,#6366f1,#a78bfa)':pct>25?'linear-gradient(90deg,#f59e0b,#fbbf24)':'linear-gradient(90deg,#ef4444,#f87171)'; }
    if(left>0) rafId=requestAnimationFrame(tick);
  }
  rafId=requestAnimationFrame(tick);
}

function renderPlayers(players){
  const list=document.getElementById('playersList'),count=document.getElementById('playerCount'),stat=document.getElementById('statPlayers');
  const n=players?.length??0;
  if(count)count.textContent=n; if(stat)stat.textContent=n;
  if(!list)return;
  if(!n){ list.innerHTML='<div style="color:rgba(148,163,184,.28);font-size:13px;padding:8px 0">No players yet…</div>'; return; }
  const sorted=[...players].sort((a,b)=>(b.score||0)-(a.score||0));
  list.innerHTML=sorted.map((p,i)=>`<div class="player-row"><div class="player-rank">${i+1}</div><div class="player-avatar">${escHtml((p.name||'?').charAt(0).toUpperCase())}</div><div class="player-name" title="${escHtml(p.name)}">${escHtml(p.name||'—')}</div><div class="player-score">${p.score??0}</div></div>`).join('');
}

async function poll(){
  try{
    const r=await fetch('api/session_state.php?pin='+encodeURIComponent(pin)+'&rev='+encodeURIComponent(lastRev),{cache:'no-store'});
    const j=await r.json();
    if(j.rev)lastRev=j.rev; if(j.unchanged)return;
    if(!j.ok){ document.getElementById('qText').innerHTML='<span style="color:#f87171">Session not found</span>'; return; }
    const s=String(j.state||'').toLowerCase(),q=j.question,players=j.players||[],secs=j.seconds_left,stats=j.stats||{};
    const pill=document.getElementById('statePill');
    if(pill){ pill.className='host-state-pill '+pillClass(s); pill.textContent=pillLabel(s); }
    const ans=document.getElementById('statAnswered'),cor=document.getElementById('statCorrect');
    if(ans)ans.textContent=stats.answered??'—'; if(cor)cor.textContent=stats.correct??'—';
    renderPlayers(players);
    const qText=document.getElementById('qText'),qNum=document.getElementById('qNum'),opts=document.getElementById('optsWrap');
    if(q&&q.question_text){
      if(qText)qText.innerHTML=`<div class="host-q-text">${escHtml(q.question_text)}</div>`;
      if(qNum)qNum.textContent='Question #'+(q.order_num||q.id||'');
      if(opts&&Array.isArray(q.options)){
        opts.style.display='grid';
        const correctId=String(q.correct_option_id||'');
        opts.innerHTML=q.options.slice(0,4).map((o,i)=>{
          const isC=(s==='reveal'||s==='ended')&&String(o.id)===correctId;
          return `<div class="host-opt ${isC?'correct':''}"><div class="opt-letter ${optColors[i]}">${letters[i]}</div><span>${escHtml(o.option_text||'')}</span>${isC?'<span style="margin-left:auto">✅</span>':''}</div>`;
        }).join('');
      }
      if(s==='question'&&Number.isFinite(secs)){ if(String(q.id)!==String(lastQid)){timerEndAt=null;lastQid=q.id;} runTimer(secs); }
      else { clearRaf(); const w=document.getElementById('timerBarWrap'),rg=document.getElementById('timerRing'); if(w)w.style.display='none'; if(rg)rg.style.display='none'; if(s!=='question')timerEndAt=null; document.getElementById('statTime').textContent='—'; }
    } else {
      if(qText)qText.innerHTML=`<div class="host-waiting">${s==='lobby'?'⏳ Lobby — waiting to start…':s==='ended'?'🏁 Game ended':'Waiting in '+s+'…'}</div>`;
      if(qNum)qNum.textContent='—'; if(opts)opts.style.display='none';
      clearRaf(); const w=document.getElementById('timerBarWrap'),rg=document.getElementById('timerRing');
      if(w)w.style.display='none'; if(rg)rg.style.display='none';
      document.getElementById('statTime').textContent='—'; timerEndAt=null;
    }
  }catch(e){console.error(e);}
}

document.querySelectorAll('[data-action]').forEach(btn=>{
  btn.addEventListener('click',async()=>{
    const action=btn.dataset.action;
    if(action==='end'&&!confirm('End this game session?'))return;
    btn.disabled=true;
    try{
      const r=await fetch('api/host_action.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({pin,action})});
      const j=await r.json();
      if(j.ok)showToast('✓ '+action+' sent','ok'); else showToast(j.error||'Failed','err');
    }catch(e){showToast('Network error','err');}
    finally{btn.disabled=false;}
  });
});

setInterval(poll,1200);
poll();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>