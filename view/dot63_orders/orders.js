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
        const result = await query({action: 'proof', order_id: order.id}, signal);
        if (signal.aborted) return;
        const details = result.order;
        content.replaceChildren(...details.jobs.map(job => proofJob(details, job, signal)), deliveryRow(details));
      } catch (error) {
        if (signal.aborted) return;
        loaded = false;
        status.textContent = error.message;
      }
    });
    return row;
  }

  function money(value, currency) {
    if (value == null || value === '' || !Number.isFinite(Number(value))) return 'Not recorded';
    if (!/^[a-z]{3}$/i.test(currency || '')) return Number(value).toFixed(2);
    return Number(value).toLocaleString('en-GB', {style: 'currency', currency});
  }

  function facts(fields) {
    const list = element('dl', '', 'proof-facts');
    for (const [label, value] of fields) {
      const pair = document.createElement('div');
      pair.append(element('dt', label), element('dd', value ?? 'Not recorded'));
      list.append(pair);
    }
    return list;
  }

  function proofJob(order, job, signal) {
    const details = element('details', '', 'proof-job');
    details.name = 'jobs-' + order.id;
    details.append(jobSummary(job, 'summary'));
    details.addEventListener('toggle', () => {
      if (!details.open || details.childElementCount > 1) return;
      const body = element('div', '', 'proof-body');
      const data = document.createElement('div');
      const fields = [
        ['Product SKU', job.sku], ['Created', job.created_at],
        ['Unit price', money(job.price_per_unit, order.currency)], ['Subtotal', money(job.subtotal, order.currency)]
      ];
      if (job.id_order) fields.push(['Legacy order reference', job.id_order]);
      data.append(facts(fields), element('h3', 'Selected options'));
      if (!job.options.length) data.append(element('p', 'No options recorded.'));
      for (const option of job.options) {
        const line = element('div', '', 'proof-option');
        if (option.image) {
          const image = document.createElement('img');
          image.alt = '';
          image.addEventListener('error', () => image.remove());
          image.src = root.dataset.dotBase + '/' + option.image;
          line.append(image);
        }
        const info = document.createElement('div');
        info.append(element('strong', [option.type, option.name || 'Option'].filter(Boolean).join(' · ')),
          element('small', ['Variation #' + option.id, option.sku].filter(Boolean).join(' · ')));
        line.append(info, element('span', 'Qty ' + (option.quantity || '—')),
          element('span', money(option.price, order.currency)));
        data.append(line);
      }
      data.append(element('h3', 'Notes'), element('p', job.notes || 'No notes.'));
      const art = element('section', '', 'proof-artwork');
      art.append(element('h3', 'Artwork'));
      body.append(data, art);
      details.append(body);
      if (job.has_artwork) previewArtwork(art, order.id, job.job_id, signal);
      else art.append(element('p', 'No artwork supplied.'));
    });
    return details;
  }

  async function previewArtwork(art, orderId, jobId, signal) {
    const url = new URL('../../controller/dot63/order_artwork.php', document.baseURI);
    url.search = new URLSearchParams({order_id: orderId, job_id: jobId});
    const link = element('a', 'Open PDF ↗');
    link.href = url.href;
    link.target = '_blank';
    link.rel = 'noopener noreferrer';
    const status = element('p', 'Loading preview…');
    status.setAttribute('role', 'status');
    art.append(status, link);
    let task;
    try {
      const [response, pdf] = await Promise.all([fetch(url, {signal}), import('../global/vendor/pdfjs/pdf.min.js')]);
      if (!response.ok) {
        link.remove();
        status.textContent = 'Artwork file unavailable.';
        return;
      }
      const bytes = await response.arrayBuffer();
      if (signal.aborted) return;
      const base = new URL('../global/vendor/pdfjs/', document.baseURI);
      pdf.GlobalWorkerOptions.workerSrc = new URL('pdf.worker.min.js', base).href;
      task = pdf.getDocument({data: bytes, wasmUrl: new URL('wasm/', base).href, isEvalSupported: false});
      const file = await task.promise;
      const first = await file.getPage(1);
      const {width, height} = first.getViewport({scale: 1});
      const viewport = first.getViewport({scale: 1200 / Math.max(width, height)});
      const canvas = document.createElement('canvas');
      canvas.width = Math.ceil(viewport.width);
      canvas.height = Math.ceil(viewport.height);
      canvas.setAttribute('role', 'img');
      canvas.setAttribute('aria-label', 'Artwork preview for job #' + jobId);
      await first.render({canvas, viewport}).promise;
      if (signal.aborted) return;
      status.before(canvas);
      status.textContent = 'Page 1 of ' + file.numPages;
    } catch (error) {
      if (!signal.aborted) status.textContent = 'Preview unavailable. Open the PDF to view the artwork.';
    } finally {
      if (task) await task.destroy();
    }
  }

  function deliveryRow(order) {
    const details = element('details', '', 'proof-delivery');
    const summary = document.createElement('summary');
    const address = order.shipping;
    const location = [address.town_city, address.postcode, address.country].filter(Boolean).join(', ');
    summary.append(element('strong', 'Delivery Options'), element('small', location || 'No destination recorded'));
    const info = element('div', '', 'delivery-info');
    const destination = [
      [address.first_name, address.last_name].filter(Boolean).join(' '), address.company_name,
      address.street_address_1, address.street_address_2, location
    ].filter(Boolean).join('\n');
    info.append(facts([
      ['Delivery address', destination || 'Not recorded'],
      ['Contact', [address.email, address.phone].filter(Boolean).join('\n') || 'Not recorded'],
      ['Delivery charged', money(order.shipping_total, order.currency)]
    ]), element('h3', 'Current delivery options by job'));
    details.append(summary, info);
    details.addEventListener('toggle', async () => {
      if (!details.open || info.querySelector('p, .delivery-job')) return;
      const status = element('p', 'Loading delivery options…');
      info.append(status);
      try {
        const { commonDelivery } = await import(root.dataset.dotBase + '/view/global/delivery_options/common_delivery.js');
        for (const job of order.jobs) {
          const line = element('div', '', 'delivery-job');
          line.append(element('strong', ['Job #' + job.job_id, job.product].filter(Boolean).join(' · ')));
          const catalog = job.delivery;
          let text = 'Options unavailable';
          if (catalog) {
            // Same base-tier rule as the cart. Extra tiers are resolved by commonDelivery.
            const baseIds = catalog.variations.filter(v => v.mode === 'prices').map(v => v.id);
            const tier = item => catalog.prices.find(p => p.variationId === item.id);
            const bases = job.options.filter(item => baseIds.includes(item.id) && tier(item));
            const base = bases.find(item => Number(item.price) > 0) || bases.at(-1);
            const result = commonDelivery(catalog, job.options.map(item => item.id), base && tier(base).id,
              job.quantity, Math.round(Number(job.subtotal) * 100));
            text = result.configured ? 'No common delivery time' : 'No delivery times configured';
            if (result.options.length) text = result.options.map(option =>
              option.days + (option.days === 1 ? ' working day' : ' working days') + ' · ' +
              (option.pence ? '+' + money(option.pence / 100, 'GBP') : 'Free')).join('\n');
          }
          line.append(element('span', text));
          info.append(line);
        }
        status.remove();
      } catch (error) {
        status.textContent = 'Delivery options are temporarily unavailable.';
      }
    });
    return details;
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
