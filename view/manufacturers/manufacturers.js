(() => {
  const byId = id => document.getElementById(id);
  const form = byId('mf-edit');
  const status = byId('mf-status');
  const error = byId('mf-error');
  const field = key => form.elements.namedItem(key);
  const node = (tag, label, cls = '') => {
    const el = document.createElement(tag);
    el.className = cls;
    el.textContent = label;
    return el;
  };
  const check = (label, value, change) => {
    const box = document.createElement('input');
    box.type = 'checkbox';
    box.checked = value;
    box.onchange = () => change(box.checked);
    const wrapper = node('label', label, 'check');
    wrapper.prepend(box);
    return wrapper;
  };
  const api = async (action, payload = {}) => {
    const r = await fetch('../../controller/promoflow/manufacturers.php', {
      method: 'POST', headers: {'Content-Type':'application/json'},
      body: JSON.stringify({ action, _csrf: byId('mf').dataset.token, ...payload })
    });
    const data = await r.json();
    if (!r.ok || !data.success) throw new Error(data.error || 'Request failed.');
    return data;
  };

  let items = [], profile = null, suppliers = [], opening = false;
  function list() {
    const term = byId('mf-search').value.trim().toLowerCase();
    const filter = byId('mf-filter').value;
    const visible = items.filter(m => (!filter || String(m.active) === filter) &&
      [m.name,m.country,m.email].join(' ').toLowerCase().includes(term));
    byId('mf-count').textContent = visible.length + ' of ' + items.length;
    const root = byId('mf-items');
    root.replaceChildren();
    if (!visible.length) root.append(node('p', items.length ? 'No matching manufacturers.' : 'Add a manufacturer to start linking suppliers and products.'));
    for (const m of visible) {
      const row = node('article', '', 'factory');
      const info = node('div','');
      info.append(node('strong',m.name),node('span',m.email));
      const edit = node('button','View & edit');
      edit.onclick = () => open(Number(m.manufacturer_id));
      edit.setAttribute('aria-label','Edit ' + m.name);
      row.append(info,node('span',m.country || '—'),node('span',m.suppliers + (Number(m.suppliers) === 1 ? ' supplier' : ' suppliers')),
        node('span',Number(m.active) ? 'Active' : 'Inactive',Number(m.active) ? 'active' : ''),edit);
      root.append(row);
    }
  }

  async function directory(message = '') {
    form.hidden = true;
    form.reset();
    byId('mf-list').hidden = false;
    byId('new-maker').hidden = false;
    status.textContent = message;
    try {
      items = (await api('directory')).items;
      list();
    } catch (e) { status.textContent = e.message; }
  }
  function count() {
    byId('mf-links').textContent = suppliers.filter(s => s.assigned).length + ' linked';
  }
  function filterSuppliers() {
    const q = byId('mf-supplier-search').value.trim().toLowerCase();
    for (const el of byId('mf-suppliers').children) el.hidden = !el.dataset.key.includes(q);
  }
  function supplierRow(s) {
    const row = node('section','','supplier');
    row.dataset.key = (s.name+' '+s.email).toLowerCase();
    const detail = node('div','','choices');
    const linked = check(s.name + ' · ' + s.email, s.assigned, on => {
      s.assigned = on;
      detail.hidden = !on;
      count();
      if (on) load();
    });
    const catalog = node('div','','catalog');
    const all = check('All products, including future products',s.all_products,on => {
      s.all_products = on;
      catalog.hidden = on;
      if (!on) load();
    });
    const shipping = check('Allow sharing the delivery address',s.allow_delivery,on => s.allow_delivery = on);
    detail.append(all,shipping,catalog);
    detail.hidden = !s.assigned;
    catalog.hidden = s.all_products;
    row.append(linked,detail);
    async function load() {
      if (s.all_products || s.loaded || s.loading) return;
      s.loading = true;
      catalog.textContent = 'Loading products…';
      try {
        const {products} = await api('products',{supplier_id:s.supplier_id});
        const search = document.createElement('input');
        search.type = 'search';
        search.placeholder = 'Find a product or SKU';
        search.setAttribute('aria-label','Products for ' + s.name);
        const options = node('div','','options');
        for (const p of products) {
          const id = Number(p.product_id);
          options.append(check([p.name,p.sku].filter(Boolean).join(' · ') || 'Product ' + id,s.products.has(id),
            on => on ? s.products.add(id) : s.products.delete(id)));
        }
        search.oninput = () => {
          for (const el of options.children) el.hidden = !el.textContent.toLowerCase().includes(search.value.toLowerCase());
        };
        catalog.replaceChildren(search,options);
        if (!products.length) catalog.textContent = 'This supplier has no products.';
        s.loaded = true;
      } catch(e) {
        catalog.textContent = e.message;
        const retry = node('button','Retry');
        retry.type = 'button';
        retry.onclick = load;
        catalog.append(retry);
      } finally { s.loading = false; }
    }
    if (s.assigned) load();
    return row;
  }

  async function open(id) {
    if (opening) return;
    opening = true;
    status.textContent = 'Loading…';
    try {
      const data = await api('editor',{id});
      profile = data.profile;
      form.reset();
      error.textContent = status.textContent = '';
      byId('mf-title').textContent = profile ? profile.name : 'New manufacturer';
      byId('login-note').textContent = Number(profile?.has_login) ?
        'Profile access enabled. Leave the password blank to keep it.' :
        'Set a password to allow sign in with the production email. The profile is read-only.';
      for (const key of ['name','email','country','address','phone','city','contact_name','active']) {
        if (profile) field(key).value = profile[key];
      }
      field('password').disabled = false;
      byId('remove-maker').hidden = !profile;
      byId('new-maker').hidden = byId('mf-list').hidden = true;
      suppliers = data.suppliers.map(s => ({...s,supplier_id:Number(s.supplier_id),assigned:!!Number(s.assigned),
        all_products:!!Number(s.all_products),allow_delivery:!!Number(s.allow_delivery),products:new Set(s.products)}));
      suppliers.sort((a,b) => Number(b.assigned)-Number(a.assigned));
      byId('mf-suppliers').replaceChildren(...suppliers.map(supplierRow));
      if (!suppliers.length) byId('mf-suppliers').textContent = 'No suppliers registered yet.';
      count();
      form.hidden = false;
      field('name').focus();
    } catch (e) { status.textContent = e.message; }
    finally { opening = false; }
  }

  async function commit(deleting) {
    if (deleting && !confirm('Delete ' + profile.name + ' and its permissions? Suppliers, products and email history will be kept.')) return;
    const id = profile ? Number(profile.manufacturer_id) : null;
    const revision = Number(profile?.revision);
    const permissions = suppliers.filter(s=>s.assigned).map(s=>({supplier_id:s.supplier_id,
      all_products:s.all_products, allow_delivery:s.allow_delivery, products:s.all_products?[]:[...s.products]}));
    const data = Object.fromEntries(new FormData(form));
    const payload = deleting ? {id,revision} : {...data,manufacturer_id:id, revision, permissions,
      active:data.active==='1',disable_login:field('disable_login').checked};
    form.inert = true;
    error.textContent = '';
    try {
      await api(deleting?'delete':'save', payload);
      byId('mf-search').value = byId('mf-filter').value = '';
      await directory(deleting?'Manufacturer deleted.':'Manufacturer and permissions saved.');
      byId('new-maker').focus();
    } catch (e) { error.textContent = e.message; }
    finally { form.inert = false; }
  }
  field('disable_login').onchange = e => field('password').disabled = e.target.checked;
  byId('new-maker').onclick = () => open(null);
  byId('mf-search').oninput = byId('mf-filter').onchange = list;
  byId('mf-supplier-search').oninput = filterSuppliers;
  byId('mf-back').onclick = () => directory();
  byId('remove-maker').onclick = () => commit(true);
  form.onsubmit = e => {e.preventDefault(); commit(false);};
  form.onkeydown = e => {if (e.key==='Enter' && e.target.type==='search') e.preventDefault();};
  if (matchMedia('(max-width: 900px)').matches) {
    document.addEventListener('DOMContentLoaded', () => byId('sidebar-close').click());
  }
  directory();
})();
