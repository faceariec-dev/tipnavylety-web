/* Tipnavylety.cz – drobné interakce (bez frameworku) */
(function(){
  // Mobilní menu
  var head=document.querySelector('.site-head'), burger=document.querySelector('.burger');
  if(burger) burger.addEventListener('click',function(){
    var o=head.classList.toggle('open'); burger.setAttribute('aria-expanded',o);
  });

  // Záložky kategorií + rychlé filtry ve výpisu
  var list=document.querySelector('[data-list]');
  if(list){
    var items=[].slice.call(list.querySelectorAll('li[data-cat]'));
    var state={cat:'all',flags:{}};
    function apply(){
      var shown=0;
      items.forEach(function(li){
        var ok=(state.cat==='all'||li.dataset.cat===state.cat);
        Object.keys(state.flags).forEach(function(f){ if(state.flags[f] && (' '+li.dataset.flags+' ').indexOf(' '+f+' ')<0) ok=false; });
        if(!state.flags.closed && li.dataset.closed==='1') ok=false;
        li.hidden=!ok; if(ok) shown++;
      });
      var c=document.querySelector('[data-count]'); if(c) c.textContent=shown;
      if(window.tnvMap) window.tnvMap.filter(items.filter(function(li){return !li.hidden}).map(function(li){return li.dataset.id}));
    }
    document.querySelectorAll('.tabs button').forEach(function(b){
      b.addEventListener('click',function(){
        document.querySelectorAll('.tabs button').forEach(function(x){x.setAttribute('aria-selected','false')});
        b.setAttribute('aria-selected','true'); state.cat=b.dataset.cat; apply();
      });
    });
    document.querySelectorAll('.chip[data-flag]').forEach(function(b){
      b.addEventListener('click',function(){
        var on=b.getAttribute('aria-pressed')!=='true'; b.setAttribute('aria-pressed',on);
        state.flags[b.dataset.flag]=on; apply();
      });
    });
    apply();
  }

  // Video se načte až po kliknutí
  document.querySelectorAll('.video button[data-yt]').forEach(function(b){
    b.addEventListener('click',function(){
      var f=document.createElement('iframe');
      f.src='https://www.youtube-nocookie.com/embed/'+b.dataset.yt+'?autoplay=1';
      f.allow='autoplay; encrypted-media; picture-in-picture'; f.allowFullscreen=true; f.title=b.getAttribute('aria-label')||'Video';
      b.replaceWith(f);
    });
  });

  // Galerie (lightbox)
  var links=[].slice.call(document.querySelectorAll('[data-lb]'));
  if(links.length){
    var lb=document.createElement('div'); lb.className='lb'; lb.setAttribute('role','dialog'); lb.setAttribute('aria-label','Galerie');
    lb.innerHTML='<img alt=""><button class="x" aria-label="Zavřít">×</button><button class="p" aria-label="Předchozí">‹</button><button class="n" aria-label="Další">›</button>';
    document.body.appendChild(lb);
    var img=lb.querySelector('img'), i=0;
    function show(k){ i=(k+links.length)%links.length; img.src=links[i].href; img.alt=links[i].dataset.alt||''; lb.classList.add('on'); }
    links.forEach(function(a,k){ a.addEventListener('click',function(e){ e.preventDefault(); show(k); }); });
    lb.querySelector('.x').onclick=function(){lb.classList.remove('on')};
    lb.querySelector('.p').onclick=function(){show(i-1)};
    lb.querySelector('.n').onclick=function(){show(i+1)};
    lb.addEventListener('click',function(e){ if(e.target===lb) lb.classList.remove('on'); });
    document.addEventListener('keydown',function(e){ if(!lb.classList.contains('on')) return;
      if(e.key==='Escape') lb.classList.remove('on'); if(e.key==='ArrowLeft') show(i-1); if(e.key==='ArrowRight') show(i+1); });
  }

  // Mapy (Leaflet + OpenStreetMap)
  document.querySelectorAll('[data-map]').forEach(function(el){
    if(!window.L) return;
    var pts=JSON.parse(el.dataset.map||'[]'); if(!pts.length){ el.style.display='none'; return; }
    var map=L.map(el,{scrollWheelZoom:false});
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:18,attribution:'&copy; OpenStreetMap'}).addTo(map);
    var colors={a:'#1F5C3F',h:'#C8431F',m:'#2F5468',u:'#7A4E9A',o:'#B8860B',c:'#2E8B9A'};
    var markers={};
    pts.forEach(function(p){
      var m=L.circleMarker([p.lat,p.lng],{radius:8,color:'#fff',weight:2,fillColor:colors[p.c]||'#C8431F',fillOpacity:1});
      if(p.t) m.bindPopup('<a href="'+p.u+'"><b>'+p.t+'</b></a>'+(p.r?'<br>'+p.r:''));
      m.addTo(map); markers[p.id]=m;
    });
    function fit(){ var g=L.featureGroup(Object.keys(markers).map(function(k){return markers[k]}).filter(function(m){return map.hasLayer(m)}));
      if(g.getLayers().length===1) map.setView(g.getLayers()[0].getLatLng(),12); else if(g.getLayers().length) map.fitBounds(g.getBounds().pad(0.1)); }
    fit();
    if(el.hasAttribute('data-filterable')) window.tnvMap={filter:function(ids){
      Object.keys(markers).forEach(function(k){ if(ids.indexOf(k)>=0) markers[k].addTo(map); else map.removeLayer(markers[k]); }); fit(); }};
  });

  // Souhlas s cookies (uloženo v localStorage „tnv-consent“ na 12 měsíců)
  (function(){
    var bar=document.querySelector('.cookiebar');
    if(!bar){ // souhlas řeší lišta Googlu: „Nastavení cookies“ otevře její volby
      document.querySelectorAll('[data-cookie-settings]').forEach(function(b){ b.addEventListener('click',function(e){ e.preventDefault();
        window.googlefc=window.googlefc||{}; googlefc.callbackQueue=googlefc.callbackQueue||[]; googlefc.callbackQueue.push(function(){ googlefc.showRevocationMessage(); }); }); });
      return;
    }
    var KEY='tnv-consent', YEAR=365*24*3600*1000, saved=null;
    try{ saved=JSON.parse(localStorage.getItem(KEY)||'null'); }catch(e){}
    if(saved && Date.now()-saved.t>YEAR) saved=null;
    window.tnvConsent=saved||{marketing:false};
    var opts=bar.querySelector('.cb-opts'), save=bar.querySelector('[data-cb=save]'), setBtn=bar.querySelector('[data-cb=settings]');
    function store(m){ var v={marketing:m,t:Date.now()}; window.tnvConsent=v;
      try{ localStorage.setItem(KEY,JSON.stringify(v)); }catch(e){} bar.hidden=true; }
    function open(full){ bar.hidden=false; opts.hidden=!full; save.hidden=!full; setBtn.hidden=!!full;
      bar.querySelector('[data-cat=marketing]').checked=!!window.tnvConsent.marketing; }
    bar.addEventListener('click',function(e){ var b=e.target.closest('[data-cb]'); if(!b) return; var k=b.dataset.cb;
      if(k==='all') store(true); else if(k==='necessary') store(false); else if(k==='settings') open(true);
      else if(k==='save') store(bar.querySelector('[data-cat=marketing]').checked); });
    document.querySelectorAll('[data-cookie-settings]').forEach(function(b){ b.addEventListener('click',function(e){ e.preventDefault(); open(true); }); });
    if(!saved) open(false);
  })();
})();
