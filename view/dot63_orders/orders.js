(() => {
  const root = document.getElementById('doc63-orders');
  const tabs = [...root.querySelectorAll('[role="tab"]')];
  const panel = root.querySelector('[role="tabpanel"]');
  const list = document.getElementById('orders-list');
  const message = document.getElementById('orders-message');
  const footer = panel.querySelector('footer');
  const previous = document.getElementById('orders-prev');
  const next = document.getElementById('orders-next');
  const empty = {
    pending_proof: ['No orders awaiting proof', 'New paid orders and jobs awaiting proof will appear here.'],
    in_production: ['No orders in production', 'Orders will appear here when production starts.'],
    shipped: ['No shipped orders', 'Orders will appear here when a job ships.'],
    delivered: ['No delivered orders', 'Orders will appear here once all jobs are delivered.'],
    returns: ['No returns', 'Orders with returned jobs will appear here.']
  };
  let page = 1;
  let request;

  function element(tag, text, className = '') {
    const item = document.createElement(tag);
    item.className = className;
    item.textContent = text;
    return item;
  }

  async function query(input, signal) {
    const response = await fetch('../../controller/dot63/orders.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json' }, signal,
      body: JSON.stringify({...input, _csrf: root.dataset.token})
    });
    const result = await response.json();
    if (!response.ok || !result.success) throw new Error(result.error || 'Please try again.');
    return result;
  }

  function jobSummary(job, tag) {
    const line = element(tag, '', 'order-job');
    const product = document.createElement('span');
    product.append(element('strong', job.product || 'Product unavailable'), element('small', 'Job #' + job.job_id));
    const stage = job.status === 'ordered' ? 'New order' : (job.status || 'Unknown').replaceAll('_', ' ');
    line.append(product, element('span', job.supplier || 'Supplier unavailable'),
      element('span', 'Qty ' + job.quantity), element('span', stage, 'job-stage'));
    return line;
  }

  function section(label, description, className) {
    const details = element('details', '', 'proof-section ' + className);
    const summary = document.createElement('summary');
    summary.append(element('strong', label), element('small', description));
    details.append(summary);
    return details;
  }

  function promotions(order) {
    const code = order.promotion_code?.trim();
    const applied = code || (Number(order.discount_total) > 0 ? 'Discount applied' : 'No promotion');
    const details = section('Promotions', applied, 'proof-promotions');
    const body = element('dl', '', 'proof-facts delivery-info');
    const currency = /^[a-z]{3}$/i.test(order.currency) ? order.currency : 'GBP';
    const format = new Intl.NumberFormat('en-GB', {style: 'currency', currency});
    for (const [label, value] of [
      ['Order subtotal', order.subtotal], ['Discount', order.discount_total],
      ['Delivery charged', order.shipping_total], ['Order total', order.total_amount]
    ]) {
      const pair = document.createElement('div');
      const recorded = value != null && value !== '' && Number.isFinite(Number(value));
      pair.append(element('dt', label), element('dd', recorded ? format.format(value) : 'Not recorded'));
      body.append(pair);
    }
    details.append(body);
    return details;
  }

  function deliveryTimes(jobs) {
    const times = jobs.map(job => {
      const days = job.delivery_time_days;
      if (days == null || days === '') return 'Not recorded';
      return days + (Number(days) === 1 ? ' working day' : ' working days');
    });
    const details = section('Delivery time', new Set(times).size === 1 ? times[0] : 'See each job', 'proof-times');
    const body = element('div', '', 'delivery-info');
    jobs.forEach((job, index) => {
      const line = element('div', '', 'delivery-job');
      line.append(element('strong', ['Job #' + job.job_id, job.product].filter(Boolean).join(' · ')),
        element('span', times[index]));
      body.append(line);
    });
    details.append(body);
    return details;
  }

  function orderRow(order, pending, signal) {
    const row = document.createElement('article');
    const title = element('h2', 'Order #' + order.id);
    const date = element('time', (order.created_at || '').slice(0, 10));
    if (!pending) {
      const header = document.createElement('header');
      header.append(title, date);
      row.append(header, ...order.jobs.map(job => jobSummary(job, 'div')));
      return row;
    }

    const accordion = element('details', '', 'proof-order');
    accordion.name = 'pending-orders';
    const heading = document.createElement('summary');
    heading.append(title, element('small', order.jobs.length + (order.jobs.length === 1 ? ' job' : ' jobs')), date);
    const content = element('div', '', 'proof-content');
    accordion.append(heading, content);
    row.append(accordion);
    let loaded = false;
    accordion.addEventListener('toggle', async () => {
      if (!accordion.open || loaded) return;
      loaded = true;
      const status = element('p', 'Loading jobs…', 'proof-status');
      status.setAttribute('role', 'status');
      content.replaceChildren(status);
      try {
        const dotBase = root.dataset.dotBase;
        const [result, {createOrderView}] = await Promise.all([
          query({action: 'proof', order_id: order.id}, signal),
          import(dotBase + '/view/global/order_details/order_details.js?v=' + root.dataset.detailsVersion)
        ]);
        if (signal.aborted) return;
        const {proofJob, deliveryRow} = createOrderView({
          dotBase, pdfBase: '../global/vendor/pdfjs/',
          artworkUrl: (order, job) => job.has_artwork
            ? '../../controller/dot63/order_artwork.php?' + new URLSearchParams({order_id: order.id, job_id: job.job_id})
            : null
        });
        const details = result.order;
        const count = details.jobs.reduce((total, job) => total + job.options.length, 0);
        const jobs = section('Jobs', count + (count === 1 ? ' item' : ' items'), 'proof-jobs');
        jobs.open = true;
        for (const job of details.jobs) {
          const entry = proofJob(details, job, signal);
          // Allow simultaneous previews here while suppliers use a single-job accordion.
          entry.removeAttribute('name');
          entry.open = true;
          jobs.append(entry);
        }
        content.replaceChildren(jobs, deliveryRow(details), promotions(details), deliveryTimes(details.jobs));
      } catch (error) {
        if (signal.aborted) return;
        loaded = false;
        status.textContent = error.message;
      }
    });
    return row;
  }

  function notice(title, detail = '', showIcon = false) {
    message.querySelector('svg').toggleAttribute('hidden', !showIcon);
    message.querySelector('strong').textContent = title;
    message.querySelector('span').textContent = detail;
    message.hidden = false;
  }

  async function load(target = 1) {
    request?.abort();
    request = new AbortController();
    const { signal } = request;
    const active = tabs.find(tab => '#' + tab.dataset.stage === location.hash) || tabs[0];
    const stage = active.dataset.stage;
    for (const tab of tabs) {
      tab.setAttribute('aria-selected', String(tab === active));
      tab.tabIndex = tab === active ? 0 : -1;
    }
    panel.setAttribute('aria-labelledby', active.id);
    panel.setAttribute('aria-busy', 'true');
    list.replaceChildren();
    footer.hidden = true;
    notice('Loading orders…');
    try {
      const result = await query({stage, page: target}, signal);
      if (signal.aborted) return;
      for (const tab of tabs) tab.querySelector('span').textContent = result.counts[tab.dataset.stage];
      page = result.page;
      message.hidden = true;
      if (!result.orders.length) notice(...empty[stage], true);
      list.replaceChildren(...result.orders.map(order => orderRow(order, stage === 'pending_proof', signal)));
      previous.disabled = page === 1;
      next.disabled = page === result.pages;
      document.getElementById('orders-page').textContent = page + ' of ' + result.pages;
      footer.hidden = result.pages <= 1;
    } catch (error) {
      if (signal.aborted) return;
      for (const tab of tabs) tab.querySelector('span').textContent = '—';
      notice('Unable to load orders', error.message);
    } finally {
      if (!signal.aborted) panel.removeAttribute('aria-busy');
    }
  }

  tabs.forEach((tab, index) => {
    tab.addEventListener('click', () => { location.hash = tab.dataset.stage; });
    tab.addEventListener('keydown', event => {
      const destination = {
        ArrowLeft: (index + tabs.length - 1) % tabs.length,
        ArrowRight: (index + 1) % tabs.length,
        Home: 0, End: tabs.length - 1
      }[event.key];
      if (destination === undefined) return;
      event.preventDefault();
      tabs[destination].focus();
      tabs[destination].click();
    });
  });
  window.addEventListener('hashchange', () => load());
  document.getElementById('orders-refresh').addEventListener('click', () => load(page));
  previous.addEventListener('click', () => load(page - 1));
  next.addEventListener('click', () => load(page + 1));
  load();
})();
