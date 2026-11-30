(() => {
    const c = window.CRUD_CONFIG;
    if (!c || typeof AdminAPI === 'undefined') return;
    const esc = v => String(v ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
    const unwrap = r => Array.isArray(r?.data) ? r.data : Array.isArray(r?.data?.data) ? r.data.data : [];
    const message = r => r?.message || 'Une erreur est survenue.';
    const endpoint = `/api/v1/admin/${c.endpoint}`;
    const listPage = async page => {
        const params = new URLSearchParams({page:String(page),per_page:'15'});
        const q = document.getElementById('crudSearch')?.value.trim();
        const status = document.getElementById('crudStatus')?.value;
        if (q) params.set('search', q); if (status) params.set('status', status);
        const res = await AdminAPI.get(`${endpoint}?${params}`);
        const rows = document.getElementById('crudRows');
        if (!res?.success) { rows.innerHTML = `<tr><td colspan="99">${esc(message(res))}</td></tr>`; return; }
        const data = unwrap(res);
        rows.innerHTML = data.length ? data.map(item => `<tr draggable="${c.module==='categories'}" data-row-id="${esc(item.id)}">${Object.keys(c.columns).map(key => `<td>${key === 'status' ? (typeof statusBadge === 'function' ? statusBadge(item[key]) : esc(item[key])) : key === 'is_active' ? (item[key] ? 'Oui' : 'Non') : esc(item[key] ?? item[key.replace('_name','')] ?? '—')}</td>`).join('')}<td><a class="btn btn-outline btn-sm" href="${c.base}/form.php?id=${encodeURIComponent(item.id)}">Modifier</a> <button class="btn btn-danger btn-sm" data-delete="${encodeURIComponent(item.id)}">Supprimer</button></td></tr>`).join('') : `<tr><td colspan="99">Aucun élément enregistré.</td></tr>`;
        if(c.module==='categories') {
            let dragging=null;
            rows.querySelectorAll('tr[data-row-id]').forEach(row=>{
                row.addEventListener('dragstart',()=>{dragging=row;row.classList.add('is-dragging')});
                row.addEventListener('dragend',()=>row.classList.remove('is-dragging'));
                row.addEventListener('dragover',event=>event.preventDefault());
                row.addEventListener('drop',async event=>{event.preventDefault();if(!dragging||dragging===row)return;row.before(dragging);const ordered_ids=[...rows.querySelectorAll('tr[data-row-id]')].map(r=>Number(r.dataset.rowId));const r=await AdminAPI.put('/api/v1/categories/reorder',{ordered_ids});r?.success?Toast.success(r.message||'Ordre mis à jour.'):Toast.error(message(r));});
            });
        }
        const pagination = res.meta?.pagination || {};
        const nav = document.getElementById('crudPagination');
        nav.innerHTML = pagination.last_page > 1 ? `<div class="pagination">${Array.from({length:pagination.last_page},(_,i)=>i+1).map(n=>`<button class="btn btn-outline btn-sm ${n===pagination.current_page?'active':''}" data-page="${n}">${n}</button>`).join('')}</div>` : '';
    };
    document.addEventListener('click', async e => {
        const del = e.target.closest('[data-delete]');
        if (del) { if (!confirm('Supprimer définitivement cet élément ?')) return; const r = await AdminAPI.del(`${endpoint}/${del.dataset.delete}`); r?.success ? (Toast.success(r.message || 'Élément supprimé.'), listPage(1)) : Toast.error(message(r)); }
        const page = e.target.closest('[data-page]'); if (page) listPage(Number(page.dataset.page));
    });
    document.getElementById('crudFilter')?.addEventListener('click', () => listPage(1));
    document.getElementById('crudSearch')?.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); listPage(1); } });

    const typeMarkup = (field, value = '') => {
        const [name,label,type,required] = field; const req = required ? 'required' : '';
        if (type === 'textarea' || type === 'json') return `<div class="form-group" style="grid-column:1/-1"><label>${esc(label)}</label><textarea class="form-control" name="${esc(name)}" ${req} ${type==='json'?'rows="8" placeholder="{}"':''}>${esc(type==='json' && typeof value==='object' ? JSON.stringify(value,null,2) : value)}</textarea></div>`;
        if (type === 'status') return `<div class="form-group"><label>${esc(label)}</label><select class="form-control" name="status"><option value="draft">Brouillon</option><option value="pending">En attente</option><option value="validated">Validé</option><option value="scheduled">Programmé</option><option value="published">Publié</option><option value="unpublished">Dépublié</option><option value="archived">Archivé</option></select></div>`;
        if (type === 'regions') return `<div class="form-group"><label>${esc(label)}</label><select class="form-control" name="${esc(name)}" ${req} data-regions><option value="">Choisir une région…</option></select></div>`;
        if (type === 'module') return `<div class="form-group"><label>${esc(label)}</label><select class="form-control" name="module" ${req}>${['destinations','tourist_sites','activities','heritage','news','events'].map(v=>`<option value="${v}">${esc(v)}</option>`).join('')}</select></div>`;
        if (type === 'gallery-type') return `<div class="form-group"><label>${esc(label)}</label><select class="form-control" name="type" ${req}>${['photo','video','mixed'].map(v=>`<option value="${v}">${v}</option>`).join('')}</select></div>`;
        if (type === 'section-type') return `<div class="form-group"><label>${esc(label)}</label><select class="form-control" name="type" ${req}>${['presentation','destinations','tourist_sites','regions','activities','heritage','news','events','galleries','banner','carousel','custom'].map(v=>`<option value="${v}">${esc(v)}</option>`).join('')}</select></div>`;
        if (type === 'platform') return `<div class="form-group"><label>${esc(label)}</label><select class="form-control" name="platform" ${req}>${['web','flutter','both'].map(v=>`<option value="${v}">${esc(v)}</option>`).join('')}</select></div>`;
        if (type === 'content-type') return `<div class="form-group"><label>${esc(label)}</label><select class="form-control" name="content_type" ${req}>${['destination','tourist_site','activity','heritage','news','event','gallery'].map(v=>`<option value="${v}">${esc(v)}</option>`).join('')}</select></div>`;
        if (type === 'checkbox') return `<div class="form-group"><label><input type="checkbox" name="${esc(name)}" value="1" ${value ? 'checked' : ''}> ${esc(label)}</label></div>`;
        return `<div class="form-group"><label>${esc(label)}</label><input class="form-control" type="${esc(type)}" name="${esc(name)}" value="${esc(value)}" ${req} ${type==='number'?'step="any"':''}></div>`;
    };
    if (!c.editing) { listPage(1); return; }
    const form = document.getElementById('crudForm'), box = document.getElementById('crudFields'), error = document.getElementById('crudError');
    const renderSlides = (carouselId, slides=[]) => {
        const panel=document.getElementById('carouselSlidesPanel'); if(!panel)return;
        const fields=['title','subtitle','description','image','button_text','button_link','display_order'];
        panel.innerHTML=`${slides.map(s=>`<form class="slide-form card" data-slide="${esc(s.id)}" style="padding:16px;margin-bottom:12px"><div class="form-row">${fields.map(k=>`<label class="form-group">${esc(k)}<input class="form-control" name="${k}" value="${esc(s[k])}"></label>`).join('')}<label><input type="checkbox" name="is_active" ${s.is_active?'checked':''}> Active</label></div><button class="btn btn-outline btn-sm" type="submit">Mettre à jour</button> <button class="btn btn-danger btn-sm" type="button" data-slide-delete="${esc(s.id)}">Supprimer</button></form>`).join('')}<form id="newSlideForm" class="card" style="padding:16px"><h4>Nouvelle diapositive</h4><div class="form-row">${fields.map(k=>`<label class="form-group">${esc(k)}<input class="form-control" name="${k}" ${k==='image'?'required':''}></label>`).join('')}<label><input type="checkbox" name="is_active" checked> Active</label></div><button class="btn btn-primary btn-sm">Ajouter</button></form>`;
        panel.dataset.carouselId=carouselId;
        panel.querySelectorAll('.slide-form').forEach(sf=>sf.addEventListener('submit',async ev=>{ev.preventDefault();const d=Object.fromEntries(new FormData(sf));d.is_active=sf.elements.is_active.checked?1:0;const r=await AdminAPI.put(`/api/v1/carousel-slides/${sf.dataset.slide}`,d);r?.success?Toast.success(r.message||'Diapositive mise à jour.'):Toast.error(message(r));}));
        panel.querySelector('#newSlideForm')?.addEventListener('submit',async ev=>{ev.preventDefault();const sf=ev.currentTarget,d=Object.fromEntries(new FormData(sf));d.carousel_id=Number(carouselId);d.is_active=sf.elements.is_active.checked?1:0;const r=await AdminAPI.post('/api/v1/carousel-slides',d);if(!r?.success){Toast.error(message(r));return}Toast.success(r.message||'Diapositive ajoutée.');loadForm()});
        panel.onclick=async ev=>{const del=ev.target.closest('[data-slide-delete]');if(del&&confirm('Supprimer cette diapositive ?')){const r=await AdminAPI.del(`/api/v1/carousel-slides/${del.dataset.slideDelete}`);if(r?.success){Toast.success(r.message);loadForm()}else Toast.error(message(r))}};
    };
    document.getElementById('addSlide')?.addEventListener('click',()=>document.getElementById('newSlideForm')?.scrollIntoView({behavior:'smooth',block:'center'}));
    const loadForm = async () => {
        let item = {};
        if (c.id) { const r = await AdminAPI.get(`${endpoint}/${c.id}`); if (!r?.success) { error.hidden=false; error.textContent=message(r); return; } item = r.data || {}; }
        box.innerHTML = c.fields.map(f=>typeMarkup(f,item[f[0]])).join('');
        form.querySelectorAll('input[type="datetime-local"]').forEach(input=>{ if(input.value && !input.value.includes('T')) input.value=input.value.replace(' ','T').slice(0,16); });
        const status = form.elements.namedItem('status'); if (status && item.status) status.value = item.status;
        const module = form.elements.namedItem('module'); if (module && item.module) module.value = item.module;
        const typ = form.elements.namedItem('type'); if (typ && item.type) typ.value = item.type;
        const regionSelect = form.querySelector('[data-regions]');
        if (regionSelect) { const r = await AdminAPI.get('/api/v1/regions?per_page=100'); for (const region of unwrap(r)) { const op=document.createElement('option'); op.value=region.id; op.textContent=region.name; regionSelect.append(op); } if(item.region_id) regionSelect.value=item.region_id; }
        if(c.module==='carousels'&&c.id) renderSlides(c.id,item.slides||[]);
    };
    form.addEventListener('submit', async e => {
        e.preventDefault(); error.hidden=true;
        const data={}; for (const f of c.fields) { const input=form.elements.namedItem(f[0]); if (!input) continue; data[f[0]]=f[2]==='checkbox'?(input.checked?1:0):(input.value===''?null:input.value); if(f[2]==='json' && input.value.trim()){try{data[f[0]]=JSON.parse(input.value)}catch(_){error.hidden=false;error.textContent='La configuration doit être un JSON valide.';input.focus();return}} }
        const r = c.id ? await AdminAPI.put(`${endpoint}/${c.id}`,data) : await AdminAPI.post(endpoint,data);
        if (!r?.success) { error.hidden=false; error.textContent=message(r); return; }
        Toast.success(r.message || 'Enregistré.');
        if(c.module==='carousels'&&!c.id){const id=r.data?.id||r.data?.carousel?.id;if(id){window.location.href=`${c.base}/form.php?id=${id}`;return}}
        window.location.href=`${c.base}/index.php`;
    });
    loadForm();
})();
