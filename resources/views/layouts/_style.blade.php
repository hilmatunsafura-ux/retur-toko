<style>
@import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
:root{--ungu:#0f766e;--ungu-m:#14b8a6;--ungu-t:#ccfbf1;--bg:#f1f5f9;--kartu:#fff;--garis:#e2e8f0;--teks:#0f172a;--abu:#64748b;--merah:#be123c;--merah-t:#ffe4e6;--hijau:#15803d;--oranye:#d97706;--input:#fff;--head:#f8fafc;--nav:#0f172a}
@media (prefers-color-scheme: dark){:root{--bg:#0b1220;--kartu:#111b2e;--garis:#25324a;--teks:#e5edf7;--abu:#94a3b8;--ungu-t:#134e4a;--merah-t:#4c0519;--merah:#fda4af;--hijau:#86efac;--input:#0b1220;--head:#16233b;--nav:#060b16;color-scheme:dark}}
*{box-sizing:border-box}body{margin:0;font-family:'Plus Jakarta Sans',system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:var(--bg);color:var(--teks);font-size:15px}
.app{display:block;min-height:100vh}
.sidebar{display:flex;align-items:center;gap:28px;background:var(--nav);color:#fff;padding:0 32px;height:64px;position:sticky;top:0;z-index:20;box-shadow:0 1px 0 rgba(255,255,255,.06)}
.brand{display:flex;gap:10px;align-items:center;border:0;padding:0;margin:0}
.brand strong{font-size:16px}.brand small{display:block;color:#5eead4;font-size:11px;letter-spacing:.6px;text-transform:uppercase}
.logo{width:36px;height:36px;border-radius:10px;background:linear-gradient(135deg,#14b8a6,#0f766e);color:#fff;display:grid;place-items:center;font-weight:800}
.sidebar nav{display:flex;flex-direction:row;gap:4px;flex:1;height:100%;align-items:stretch;overflow-x:auto}
.sidebar nav a{color:#94a3b8;text-decoration:none;padding:0 14px;display:flex;align-items:center;white-space:nowrap;font-weight:500;font-size:14px;border-bottom:3px solid transparent}
.sidebar nav a:hover{color:#fff}.sidebar nav a.active{color:#fff;border-bottom-color:#14b8a6;font-weight:600}
.logout{border:0;padding:0;margin:0}
.logout button{background:rgba(255,255,255,.08);border:0;color:#e2e8f0;font:inherit;font-size:13px;padding:8px 16px;border-radius:10px;cursor:pointer;width:auto}.logout button:hover{background:rgba(255,255,255,.16)}
.content{max-width:1240px;margin:0 auto;padding:28px 32px;min-width:0}
.topbar{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:22px;gap:12px}
.topbar h1{margin:0;font-size:25px;font-weight:800;letter-spacing:-.3px}.muted{color:var(--abu);margin:4px 0 0}
.user{display:flex;gap:10px;align-items:center}.user small{display:block;color:var(--abu);font-size:12px}
.avatar{width:40px;height:40px;border-radius:12px;background:var(--ungu);color:#fff;display:grid;place-items:center;font-weight:700}
.card{background:var(--kartu);border:1px solid var(--garis);border-radius:16px;padding:20px;box-shadow:0 1px 2px rgba(15,23,42,.05),0 6px 16px rgba(15,23,42,.04)}
.card h3{margin:0 0 14px;font-size:16px;font-weight:700}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:16px;margin-bottom:18px}
.stat{border-top:4px solid var(--ungu);padding:16px 18px}.stat span{color:var(--abu);font-size:13px;display:block}.stat strong{font-size:26px;font-weight:800}
.stat.h{border-top-color:#16a34a}.stat.o{border-top-color:var(--oranye)}.stat.m{border-top-color:#e11d48}
.grid2{display:grid;grid-template-columns:1.6fr 1fr;gap:16px;margin-bottom:18px}
@media(max-width:900px){.grid2,.kasir{grid-template-columns:1fr!important}.content{padding:16px}.sidebar{padding:0 14px;gap:12px}.brand small,.brand strong{display:none}}
.chart{display:flex;align-items:flex-end;gap:14px;height:170px;padding-top:10px;border-bottom:1px solid var(--garis)}
.chart .col{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%;font-size:12px}
.chart .bar{width:60%;background:#99f6e4;border-radius:6px 6px 0 0;min-height:2px}.chart .bar.now{background:var(--ungu)}
.labels{display:flex;gap:14px;margin-top:6px;color:var(--abu);font-size:12px}.labels span{flex:1;text-align:center}
table{width:100%;border-collapse:collapse}th{text-align:left;color:var(--abu);font-size:11.5px;text-transform:uppercase;letter-spacing:.5px;background:var(--head);padding:10px 12px}td{padding:12px;border-bottom:1px solid var(--garis)}
tbody tr:hover td{background:var(--head)}
.r{text-align:right}.c{text-align:center}
.badge{background:var(--merah-t);color:var(--merah);border-radius:8px;padding:2px 10px;font-weight:700;font-size:13px}
.list-row{display:flex;justify-content:space-between;gap:14px;padding:10px 0;border-bottom:1px solid var(--garis)}
.btn{display:inline-block;background:var(--ungu);color:#fff;border:0;border-radius:10px;padding:10px 18px;font:inherit;font-weight:600;cursor:pointer;text-decoration:none;transition:filter .15s}.btn:hover{filter:brightness(1.12)}
.btn.out{background:transparent;color:var(--merah);border:1.5px solid var(--merah)}
.btn.sm{padding:5px 12px;border-radius:8px;font-size:13px;background:var(--ungu-t);color:var(--ungu);border:1px solid var(--ungu)}
.btn.sm.d{background:var(--merah-t);color:var(--merah);border-color:var(--merah)}
.btn:disabled{opacity:.45;cursor:not-allowed}
input,select{font:inherit;padding:10px 12px;border:1.5px solid #cbd5e1;border-radius:10px;background:var(--input);color:var(--teks);width:100%}
input:focus,select:focus{outline:0;border-color:var(--ungu-m);box-shadow:0 0 0 4px rgba(20,184,166,.18)}
label{font-weight:600;font-size:14px;display:block;margin:10px 0 4px}
.toolbar{display:flex;gap:10px;align-items:center;margin-bottom:14px;flex-wrap:wrap}.toolbar input,.toolbar select{width:auto;flex:1;min-width:150px}
.alert{padding:12px 16px;border-radius:12px;margin-bottom:14px;font-weight:500}.alert.ok{background:#dcfce7;color:#166534}.alert.err{background:var(--merah-t);color:var(--merah)}
.pager{display:flex;gap:6px;justify-content:flex-end;margin-top:12px}
.pg{border:1.5px solid #cbd5e1;border-radius:8px;padding:4px 11px;color:var(--teks);text-decoration:none}.pg.on{background:var(--ungu);color:#fff;border-color:var(--ungu)}.pg.off{opacity:.5}
.foot{display:flex;justify-content:space-between;align-items:center;margin-top:12px;color:var(--abu);font-size:14px}
dialog{border:1px solid var(--garis);border-radius:18px;padding:24px;width:min(460px,92vw);background:var(--kartu);color:var(--teks)}dialog::backdrop{background:rgba(15,23,42,.5)}
.kasir{display:grid;grid-template-columns:1fr 1.1fr;gap:14px}
.item{display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--garis);gap:10px}
.item small{color:var(--abu)}.item small.low{color:var(--merah);font-weight:700}
.qty{display:inline-flex;align-items:center;border:1.5px solid #cbd5e1;border-radius:10px}.qty button{background:none;border:0;color:var(--ungu);font-size:16px;font-weight:700;padding:2px 9px;cursor:pointer}.qty span{min-width:22px;text-align:center;font-weight:700}
.total-row{display:flex;justify-content:space-between;align-items:center;margin:12px 0}.big{font-size:28px;font-weight:800;color:var(--ungu)}.kembali{font-size:22px;font-weight:800;color:var(--hijau)}
.x{background:none;border:0;color:var(--merah);font-weight:700;cursor:pointer;font-size:16px}
.st{border-radius:8px;padding:4px 11px;font-weight:700;font-size:12px;white-space:nowrap}.st.diajukan{background:#fef3c7;color:#92400e}.st.selesai{background:#dcfce7;color:#166534}.st.ditolak{background:var(--merah-t);color:var(--merah)}
.steps{display:flex;gap:8px;margin-top:14px}.step{flex:1;text-align:center;font-size:13px;color:var(--abu);padding:10px 6px;border-radius:12px;background:var(--head)}.step i{display:grid;place-items:center;width:26px;height:26px;margin:0 auto 4px;border-radius:8px;background:var(--garis);font-style:normal;font-weight:700}.step.on{color:var(--teks);font-weight:600}.step.on i{background:var(--ungu);color:#fff}.step.no i{background:#e11d48;color:#fff}
</style>