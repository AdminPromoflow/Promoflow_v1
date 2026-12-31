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

  function orderRow(order) {
    const row = document.createElement('article');
    const header = document.createElement('header');
    header.append(element('h2', 'Order #' + order.id), element('time', (order.created_at || '').slice(0, 10)));
    row.append(header);
    for (const job of order.jobs) {
      const line = element('div', '', 'order-job');
      const product = document.createElement('div');
      product.append(element('strong', job.product || 'Product unavailable'), element('small', 'Job #' + job.job_id));
      const stage = job.status === 'ordered' ? 'New order' : (job.status || 'Unknown').replaceAll('_', ' ');
      line.append(product, element('span', job.supplier || 'Supplier unavailable'),
        element('span', 'Qty ' + job.quantity), element('span', stage, 'job-stage'));
      row.append(line);
    }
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
      const response = await fetch('../../controller/dot63/orders.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' }, signal,
        body: JSON.stringify({stage, page: target, _csrf: root.dataset.token})
      });
      const result = await response.json();
      if (signal.aborted) return;
      if (!response.ok || !result.success) throw new Error(result.error || 'Please try again.');
      for (const tab of tabs) tab.querySelector('span').textContent = result.counts[tab.dataset.stage];
      page = result.page;
      message.hidden = true;
      if (!result.orders.length) notice(...empty[stage], true);
      list.replaceChildren(...result.orders.map(orderRow));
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
