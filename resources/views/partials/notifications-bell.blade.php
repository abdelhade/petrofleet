{{--
  زرار الإشعارات — partial مشترك بين جميع صفحات الـ admin
  الاستخدام: @include('partials.notifications-bell')
--}}
<style>
  /* ── Notification Bell ── */
  .notif-wrap{position:relative;display:inline-flex}
  .notif-btn{width:36px;height:36px;border:1px solid #e5e7eb;border-radius:10px;background:#fff;
    display:inline-flex;align-items:center;justify-content:center;cursor:pointer;
    color:#374151;transition:all .15s;position:relative;flex-shrink:0}
  .notif-btn:hover{border-color:#0047AB;color:#0047AB;background:#eff6ff}
  .notif-badge{position:absolute;top:-5px;left:-5px;min-width:17px;height:17px;padding:0 4px;
    border-radius:999px;background:#ef4444;color:#fff;font-size:10px;font-weight:800;
    display:none;align-items:center;justify-content:center;line-height:1;
    border:2px solid #fff;pointer-events:none}
  .notif-badge.show{display:inline-flex}

  /* ── Dropdown ── */
  .notif-dropdown{position:absolute;top:calc(100% + 8px);left:0;width:360px;max-width:calc(100vw - 24px);
    background:#fff;border:1px solid #e5e7eb;border-radius:14px;box-shadow:0 8px 32px rgba(0,0,0,.14);
    z-index:9999;display:none;flex-direction:column;overflow:hidden}
  .notif-dropdown.open{display:flex}
  .notif-dropdown-header{display:flex;align-items:center;justify-content:space-between;
    padding:12px 16px;border-bottom:1px solid #f3f4f6;flex-shrink:0}
  .notif-dropdown-header h3{margin:0;font-size:13px;font-weight:800;color:#111827}
  .notif-mark-all{font-size:11px;font-weight:700;color:#0047AB;border:0;background:none;
    cursor:pointer;padding:4px 8px;border-radius:6px;transition:background .15s}
  .notif-mark-all:hover{background:#eff6ff}
  .notif-list{overflow-y:auto;max-height:360px;flex:1}
  .notif-empty{padding:32px 16px;text-align:center;color:#9ca3af;font-size:13px}
  .notif-item{display:flex;align-items:flex-start;gap:10px;padding:12px 16px;
    border-bottom:1px solid #f9fafb;cursor:pointer;transition:background .12s;position:relative}
  .notif-item:last-child{border-bottom:0}
  .notif-item:hover{background:#f8faff}
  .notif-item.unread{background:#fafcff}
  .notif-item.unread::before{content:'';position:absolute;right:0;top:0;bottom:0;width:3px;
    background:#0047AB;border-radius:0 3px 3px 0}
  .notif-icon{width:34px;height:34px;border-radius:10px;display:flex;align-items:center;
    justify-content:center;font-size:14px;flex-shrink:0;margin-top:1px}
  .notif-icon-blue{background:#eff6ff;color:#0047AB}
  .notif-icon-green{background:#ecfdf5;color:#047857}
  .notif-icon-amber{background:#fffbeb;color:#b45309}
  .notif-icon-red{background:#fef2f2;color:#b91c1c}
  .notif-icon-gray{background:#f3f4f6;color:#6b7280}
  .notif-content{flex:1;min-width:0}
  .notif-title{font-size:12px;font-weight:700;color:#111827;margin-bottom:2px;
    white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .notif-body{font-size:11px;color:#6b7280;line-height:1.45;
    display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
  .notif-time{font-size:10px;color:#9ca3af;margin-top:3px;white-space:nowrap}
  .notif-dropdown-footer{padding:10px 16px;border-top:1px solid #f3f4f6;text-align:center;flex-shrink:0}
  .notif-footer-link{font-size:12px;font-weight:700;color:#0047AB;text-decoration:none}
  .notif-footer-link:hover{text-decoration:underline}

  @media(max-width:480px){
    .notif-dropdown{left:auto;right:0;width:calc(100vw - 16px)}
  }
</style>

<div class="notif-wrap" id="notif-wrap">
  <button class="notif-btn" id="notif-btn" type="button" aria-label="الإشعارات" aria-haspopup="true" aria-expanded="false">
    <i class="fa-solid fa-bell" style="font-size:14px"></i>
    <span class="notif-badge" id="notif-badge" aria-label="عدد الإشعارات غير المقروءة"></span>
  </button>
  <div class="notif-dropdown" id="notif-dropdown" role="menu" aria-label="الإشعارات">
    <div class="notif-dropdown-header">
      <h3>الإشعارات</h3>
      <button class="notif-mark-all" id="notif-mark-all" type="button">تعليم الكل كمقروء</button>
    </div>
    <div class="notif-list" id="notif-list">
      <div class="notif-empty">جاري التحميل...</div>
    </div>
    <div class="notif-dropdown-footer">
      <a class="notif-footer-link" href="#" id="notif-load-more">عرض المزيد</a>
    </div>
  </div>
</div>

<script>
(function(){
  const API   = '/api/v1';
  const token = localStorage.getItem('petrofleet_token');
  if(!token) return;

  let notifPage   = 1;
  let hasMore     = true;
  let isOpen      = false;
  let allNotifs   = [];

  // ── icon map per type ──────────────────────────────────────
  const iconMap = {
    fuel_transaction_completed : ['fa-gas-pump',       'notif-icon-blue'],
    low_balance_alert          : ['fa-triangle-exclamation','notif-icon-amber'],
    deposit_received           : ['fa-circle-dollar-sign','notif-icon-green'],
    transaction_flagged        : ['fa-flag',           'notif-icon-red'],
    transaction_reversed       : ['fa-rotate-left',    'notif-icon-amber'],
    new_company_registered     : ['fa-building',       'notif-icon-blue'],
    new_vehicle_added          : ['fa-car-side',       'notif-icon-blue'],
    new_driver_added           : ['fa-id-card',        'notif-icon-blue'],
    fuel_price_updated         : ['fa-droplet',        'notif-icon-green'],
  };

  function icon(type){
    const [fa, cls] = iconMap[type] ?? ['fa-bell','notif-icon-gray'];
    return `<div class="notif-icon ${cls}"><i class="fa-solid ${fa}" style="font-size:12px"></i></div>`;
  }

  function timeAgo(iso){
    if(!iso) return '';
    const diff = Math.floor((Date.now() - new Date(iso)) / 1000);
    if(diff < 60)   return 'الآن';
    if(diff < 3600) return `منذ ${Math.floor(diff/60)} د`;
    if(diff < 86400)return `منذ ${Math.floor(diff/3600)} س`;
    return `منذ ${Math.floor(diff/86400)} يوم`;
  }

  function esc(v){ return String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c]); }

  // ── fetch ──────────────────────────────────────────────────
  async function fetchNotifs(page=1, append=false){
    try{
      const res = await fetch(`${API}/notifications?limit=15&page=${page}`,{
        headers:{'Accept':'application/json','Authorization':'Bearer '+token}
      });
      if(!res.ok) return;
      const json = await res.json();
      const list = json.data?.notifications ?? [];
      const unread = json.data?.unread_count ?? 0;

      // badge
      const badge = document.getElementById('notif-badge');
      if(unread > 0){
        badge.textContent = unread > 99 ? '99+' : unread;
        badge.classList.add('show');
      } else {
        badge.classList.remove('show');
      }

      if(append){ allNotifs = [...allNotifs, ...list]; }
      else       { allNotifs = list; }

      hasMore = list.length >= 15;
      document.getElementById('notif-load-more').style.display = hasMore ? '' : 'none';

      renderList();
    }catch(e){ console.error('Notifications fetch error', e); }
  }

  // ── render ─────────────────────────────────────────────────
  function renderList(){
    const el = document.getElementById('notif-list');
    if(!allNotifs.length){
      el.innerHTML = '<div class="notif-empty">لا توجد إشعارات</div>';
      return;
    }
    el.innerHTML = allNotifs.map(n=>{
      const data  = typeof n.data === 'string' ? JSON.parse(n.data) : (n.data ?? {});
      const unread = !n.read_at;
      return `<div class="notif-item${unread?' unread':''}" role="menuitem"
                   data-id="${esc(n.id)}" onclick="notifClick('${esc(n.id)}')">
        ${icon(data.type)}
        <div class="notif-content">
          <div class="notif-title">${esc(data.title ?? 'إشعار')}</div>
          <div class="notif-body">${esc(data.body ?? '')}</div>
          <div class="notif-time">${timeAgo(n.created_at)}</div>
        </div>
      </div>`;
    }).join('');
  }

  // ── mark as read ───────────────────────────────────────────
  window.notifClick = async function(id){
    const n = allNotifs.find(x=>x.id===id);
    if(!n) return;
    if(!n.read_at){
      try{
        await fetch(`${API}/notifications/${id}/read`,{
          method:'PATCH',
          headers:{'Accept':'application/json','Authorization':'Bearer '+token}
        });
        n.read_at = new Date().toISOString();
        renderList();
        // تحديث العداد
        const badge = document.getElementById('notif-badge');
        const cur = parseInt(badge.textContent) || 0;
        const next = Math.max(0, cur-1);
        if(next === 0){ badge.classList.remove('show'); }
        else { badge.textContent = next > 99 ? '99+' : next; }
      }catch(e){}
    }
  };

  // ── mark all ───────────────────────────────────────────────
  document.getElementById('notif-mark-all').addEventListener('click', async()=>{
    try{
      await fetch(`${API}/notifications/read-all`,{
        method:'POST',
        headers:{'Accept':'application/json','Authorization':'Bearer '+token}
      });
      allNotifs.forEach(n=>{ n.read_at = n.read_at || new Date().toISOString(); });
      renderList();
      document.getElementById('notif-badge').classList.remove('show');
    }catch(e){}
  });

  // ── load more ──────────────────────────────────────────────
  document.getElementById('notif-load-more').addEventListener('click', e=>{
    e.preventDefault();
    if(!hasMore) return;
    notifPage++;
    fetchNotifs(notifPage, true);
  });

  // ── toggle dropdown ────────────────────────────────────────
  document.getElementById('notif-btn').addEventListener('click', e=>{
    e.stopPropagation();
    isOpen = !isOpen;
    document.getElementById('notif-dropdown').classList.toggle('open', isOpen);
    document.getElementById('notif-btn').setAttribute('aria-expanded', isOpen);
    if(isOpen){ notifPage=1; fetchNotifs(1, false); }
  });

  document.addEventListener('click', e=>{
    if(!document.getElementById('notif-wrap').contains(e.target)){
      isOpen = false;
      document.getElementById('notif-dropdown').classList.remove('open');
      document.getElementById('notif-btn').setAttribute('aria-expanded','false');
    }
  });

  document.addEventListener('keydown', e=>{
    if(e.key==='Escape' && isOpen){
      isOpen = false;
      document.getElementById('notif-dropdown').classList.remove('open');
      document.getElementById('notif-btn').setAttribute('aria-expanded','false');
    }
  });

  // ── polling كل 60 ثانية ────────────────────────────────────
  fetchNotifs(1);
  setInterval(()=>{ if(!isOpen) fetchNotifs(1); }, 60000);
})();
</script>
