(() => {
  const el = id => document.getElementById(id);
  const production = el('production');
  const amount = (n,word) => n+' '+word+(Number(n)===1?'':'s');
  const refresh = el('refresh-production');
  const supplierSearch = el('supplier-search');
  if (supplierSearch) {
    const links = Array.from(document.querySelectorAll('.supplier-row'));
    const status = el('supplier-count');
    function filterSuppliers() {
      const query = supplierSearch.value.trim().toLowerCase();
      let visible = 0;
      for (const link of links) {
        link.hidden = !link.querySelector('.supplier-info strong').textContent.toLowerCase().includes(query);
        if (!link.hidden) visible++;
      }
      status.textContent = !links.length ? 'No suppliers with orders yet.' :
        !visible ? 'No suppliers match your search.' : amount(visible,'supplier');
    }
    supplierSearch.addEventListener('input',filterSuppliers);
    window.addEventListener('pageshow',filterSuppliers);
    refresh.onclick = () => location.reload();
    return;
  }

  // Keep dispatch and job permissions in the existing Dot63 service.
  const dialog = el('dispatch');
  const select = el('dispatch-select');
  const preview = el('dispatch-preview');
  const picker = el('dispatch-maker');
  const jobs = el('dispatch-jobs');
  const fields = el('dispatch-fields');
  const primary = el('dispatch-primary');
  const edit = el('dispatch-edit');
  const close = el('dispatch-close');
  const status = el('dispatch-status');
  const history = el('dispatch-history');
  const node = (tag, text, cls = '') => {
    const item = document.createElement(tag);
    item.textContent = text;
    item.className = cls;
    return item;
  };
  async function request(action, input) {
    const r = await fetch(production.dataset.endpoint, {
      method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/json'},
      body:JSON.stringify({action,...input})
    });
    const result = await r.json();
    if (!r.ok || !result.success) throw new Error(result.error || 'Request failed.');
    return result;
  }
  let context, data, pending, busy = false;
  const checked = root => Array.from(root.querySelectorAll('input:checked:not(:disabled)'), x=>x.value);
  function updateFields() {
    const assigned = data.manufacturers.find(m=>m.id === Number(picker.value));
    const selected = checked(jobs).map(Number);
    const canAttach = data.jobs.some(j=>selected.includes(j.id) && j.artwork);
    for (const [key,enabled] of [['artwork',canAttach],['delivery',assigned?.delivery]]) {
      const input = fields.querySelector('[value="'+key+'"]');
      input.disabled = !enabled;
      input.parentElement.hidden = !enabled;
      if (!enabled) input.checked = false;
    }
    primary.disabled = !assigned || !selected.length;
  }
  function updateMakers() {
    const selected = checked(jobs).map(Number);
    const eligible = data.manufacturers.filter(m=>data.jobs.every(j=>!selected.includes(j.id)||j.eligible.includes(m.id)));
    const previous = picker.value;
    picker.replaceChildren(new Option('Select manufacturer',''));
    for (const m of eligible) picker.add(new Option(m.name,m.id));
    picker.disabled = !selected.length || !eligible.length;
    if (eligible.some(m=>m.id===Number(previous))) picker.value = previous;
    el('dispatch-hint').textContent = !data.manufacturers.length ? 'No active manufacturers linked. Ask the PromoFlow administrator.' :
      !selected.length ? 'Select one or more authorized jobs.' :
      !eligible.length ? 'No manufacturer can receive all these jobs. Send them in separate groups.' :
      'Only manufacturers authorized for every selected job are listed.';
    updateFields();
  }
  function showHistory(entries) {
    history.hidden = !entries.length;
    history.open = false;
    history.querySelector('div').replaceChildren(...entries.map(h=>{
      const entry = node('div','', 'history-item');
      const state = {sent:'Accepted by SMTP',failed:'Failed',sending:'Sending'}[h.status];
      entry.append(node('strong',h.manufacturer_name+' · '+state),
        node('p',h.created_at+' · Jobs '+h.job_ids+(h.included_fields?' · '+h.included_fields:'')));
      return entry;
    }));
  }
  function configure() {
    picker.value = '';
    jobs.replaceChildren();
    for (const job of data.jobs) {
      const row = node('label','','dispatch-job');
      const checkbox = node('input','');
      checkbox.type = 'checkbox';
      checkbox.value = job.id;
      checkbox.disabled = !job.eligible.length;
      checkbox.checked = data.jobs.length===1 && !checkbox.disabled;
      const info = node('span','');
      info.append(node('strong',job.name || 'Product'),node('small',
        ['Job #'+job.id, job.sku, job.artwork?'PDF available':'',checkbox.disabled?'No authorized manufacturer':''].filter(Boolean).join(' · ')));
      row.append(checkbox,info,node('span','× '+job.quantity));
      jobs.append(row);
    }
    for (const input of fields.querySelectorAll('input')) input.checked = input.defaultChecked;
    updateMakers();
    showHistory(data.history);
    select.hidden = false;
  }

  async function open(order, supplier) {
    if (dialog.open) return;
    const current = {order_id:order, admin:true, supplier_id:supplier};
    context = current;
    pending = null;
    status.textContent = 'Loading jobs…';
    el('dispatch-order').textContent = 'Order #'+order;
    el('dispatch-title').textContent = 'Email manufacturer';
    primary.textContent = 'Preview email';
    primary.disabled = history.hidden = edit.hidden = preview.hidden = select.hidden = true;
    dialog.showModal();
    try {
      const result = await request('workspace',current);
      if (context!==current || !dialog.open) return;
      data = result;
      el('dispatch-order').textContent += ' · '+data.supplier;
      status.textContent = '';
      configure();
      el('dispatch-scroll').scrollTop = 0;
    } catch(e) { if (context===current) status.textContent = e.message; }
  }
  function back() {
    pending = null;
    edit.hidden = preview.hidden = true;
    select.hidden = false;
    primary.textContent = 'Preview email';
    el('dispatch-title').textContent = 'Email manufacturer';
    el('dispatch-scroll').scrollTop = 0;
    status.textContent = '';
    updateFields();
  }
  primary.onclick = async () => {
    if (busy) return;
    if (primary.dataset.done) {dialog.close();return;}
    busy = primary.disabled = edit.disabled = close.disabled = select.inert = true;
    status.textContent = pending ? 'Sending…' : 'Preparing preview…';
    try {
      if (pending) {
        await request('send',pending);
        status.textContent = 'Email accepted by SMTP.';
        edit.hidden = true;
        primary.dataset.done = '1';
        primary.textContent = 'Done';
        el('dispatch-title').textContent = 'Email sent';
        history.hidden = true;
        pending = null;
      } else {
        const input = {...context,manufacturer_id:Number(picker.value),jobs:checked(jobs).map(Number),fields:checked(fields)};
        const result = await request('preview',input);
        pending = {...input,request_id:result.request_id};
        el('dispatch-title').textContent = 'Review email';
        el('dispatch-to').textContent = 'To: '+result.recipient;
        el('dispatch-subject').textContent = 'Subject: '+result.subject;
        el('dispatch-body').textContent = result.body;
        preview.hidden = edit.hidden = false;
        select.hidden = true;
        history.open = false;
        primary.textContent = 'Send email';
        status.textContent = '';
        el('dispatch-scroll').scrollTop = 0;
      }
    } catch(e) {
      if (pending) back();
      status.textContent = e.message;
    } finally {
      busy = primary.disabled = edit.disabled = close.disabled = select.inert = false;
    }
  };
  jobs.onchange = updateMakers;
  picker.onchange = updateFields;
  edit.onclick = back;
  close.onclick = () => dialog.close();
  dialog.oncancel = e => { if (busy) e.preventDefault(); };
  dialog.onclose = () => {context = null; delete primary.dataset.done;};
  const supplierId = Number(production.dataset.supplier);
  const search = el('production-search');
  const rows = el('production-rows');
  const count = el('production-count');
  const previous = el('production-prev');
  const next = el('production-next');
  let page = 1, version = 0, timer;
  async function list(target = 1) {
    const current = ++version;
    previous.disabled = next.disabled = true;
    count.textContent = 'Loading…';
    rows.replaceChildren();
    try {
      const result = await request('orders',{admin:true,supplier_id:supplierId,search:search.value,page:target});
      if (version!==current) return;
      const names = new Map(result.suppliers.map(s=>[Number(s.supplier_id),s.name+' · #'+s.supplier_id]));
      if (supplierId) {
        if (!names.has(supplierId)) throw new Error('Supplier unavailable.');
        el('selected-supplier').textContent = names.get(supplierId);
      }
      page = result.page;
      count.textContent = amount(result.count,'order');
      previous.disabled = page===1;
      next.disabled = page>=result.pages;
      el('production-page').textContent = page+' / '+result.pages;
      if (!result.rows.length) rows.append(node('p','No orders found.','order-empty'));
      for (const order of result.rows) {
        const row = node('article','','production-row');
        const info = node('div','');
        const id = Number(order.order_id);
        info.append(node('strong','Order #'+id),node('small',String(order.created_at||'').slice(0,10)));
        const paid = order.status==='paid';
        const button = node('button',paid?'Email manufacturer':'Awaiting payment');
        row.append(info,node('span',(order.status||'Unknown').replaceAll('_',' '),paid?'paid':'unpaid'));
        if (supplierId) {
          const group = order.suppliers.find(s=>s.id===supplierId);
          row.append(node('div',amount(group?.jobs||0,'job'),'order-jobs'));
          button.disabled = !paid || !group;
          button.onclick = () => open(id,supplierId);
        } else {
          const choice = node('select','');
          choice.setAttribute('aria-label','Supplier for order #'+id);
          if (!order.suppliers.length) choice.add(new Option('No matching supplier',''));
          if (order.suppliers.length>1) choice.add(new Option('Select supplier',''));
          for (const s of order.suppliers) choice.add(new Option(names.get(s.id)+' · '+amount(s.jobs,'job'),s.id));
          choice.disabled = !order.suppliers.length;
          choice.onchange = () => button.disabled = !paid || !choice.value;
          choice.onchange();
          button.onclick = () => open(id,Number(choice.value));
          row.append(choice);
        }
        row.append(button);
        rows.append(row);
      }
    } catch(e) { if (version===current) count.textContent = e.message; }
  }
  search.oninput = () => {clearTimeout(timer);timer=setTimeout(()=>list(),250);};
  refresh.onclick = () => list(page);
  next.onclick = () => list(page+1);
  previous.onclick = () => list(page-1);
  list();
})();
