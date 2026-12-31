// The Orders page loads this same menu from a different application path.
const promoFlowRoot = new URL('../../../', document.currentScript.src);
class Menu {
  constructor() {
    this.toggle = document.getElementById("toggle-menu");
    this.logoutLi = document.getElementById("logout");
    this.logoutLink = this.logoutLi ? this.logoutLi.querySelector("a") : null;

    // A bookmarked dashboard must return to login when its session has expired.
    this.checkSession();

    if (this.logoutLink) {
      this.logoutLink.addEventListener("click", (e) => {
        e.preventDefault();
        this.logout();
      });
    }
  }

  // check if the session is active
  checkSession() {
    fetch(new URL('controller/promoflow/session.php', promoFlowRoot).href, {
      method: "POST",
      credentials: "same-origin",
      cache: "no-store",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ action: "check" }),
    })
      .then((response) => response.json())
      .then((data) => {
        if (data.status === "error") {
          window.location.replace(new URL('view/login/index.php', promoFlowRoot).href);
        }
      })
      .catch((error) => {
        console.log("Error checking session:", error);
      });
  }

  // logout user
  logout() {
    fetch(new URL('controller/promoflow/session.php', promoFlowRoot).href, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ action: "off" }),
    })
      .then((response) => response.json())
      .then((data) => {
        if (data.status === "success") {
          // close menu if open
          if (this.toggle) this.toggle.checked = false;

          window.location.href = new URL('view/login/index.php', promoFlowRoot).href;
        }
      })
      .catch((error) => {
        console.log("Error during logout:", error);
      });
  }
}

// instantiate class on page load (script is defer)
const menu = new Menu();

// Refresh this browser only. Cookies and application storage stay intact.
(() => {
  const buttons = [...document.querySelectorAll('[data-clear-cache]')];
  const status = document.getElementById('cache-refresh-status');
  if (!buttons.length || !status) return;
  const storageKey = 'promoflow.cacheRefresh';
  const show = (message, error = false) => {
    status.textContent = message;
    status.hidden = false;
    status.classList.toggle('is-error', error);
  };
  const page = new URL(window.location.href);
  try {
    const result = JSON.parse(sessionStorage.getItem(storageKey) || 'null');
    if (result && page.searchParams.get('_pf_refresh') === result.id) {
      sessionStorage.removeItem(storageKey);
      page.searchParams.delete('_pf_refresh');
      history.replaceState(history.state, '', page.href);
      show(result.partial ? 'Página recargada. Algunos archivos no se pudieron actualizar; puedes volver a intentarlo.' : 'Caché actualizada. Los datos se han recargado.', result.partial);
      setTimeout(() => { status.hidden = true; }, 8000);
    }
  } catch { /* Cache refresh also works when browser storage is unavailable. */ }

  let busy = false;
  buttons.forEach(button => button.addEventListener('click', async () => {
    if (busy) return;
    busy = true;
    buttons.forEach(item => { item.disabled = true; item.setAttribute('aria-busy', 'true'); });
    show('Limpiando caché y actualizando la página…');
    const abort = new AbortController();
    const timeout = setTimeout(() => abort.abort(), 20000);
    try {
      const response = await fetch(new URL('controller/promoflow/clear_cache.php', promoFlowRoot).href, {
        method: 'POST', credentials: 'same-origin', cache: 'no-store', signal: abort.signal,
        headers: { 'X-Promoflow-Cache-Refresh': '1' }
      });
      if (response.status === 401) throw new Error('Inicia sesión de nuevo para limpiar la caché.');
      if (!response.ok || !(await response.json()).success) throw new Error('No se pudo limpiar la caché. Vuelve a intentarlo.');

      // Safari fallback: reload the page's static assets from the network and update
      // their HTTP cache entries, including fonts and CSS dependencies already loaded.
      const urls = new Set();
      const collect = value => {
        if (!value) return;
        const url = new URL(value, document.baseURI);
        if (url.origin === location.origin && /\.(?:css|js|mjs|png|jpe?g|gif|svg|webp|ico|woff2?|ttf|otf)$/i.test(url.pathname)) urls.add(url.href);
      };
      document.querySelectorAll('script[src],link[rel="stylesheet"][href]').forEach(item => collect(item.src || item.href));
      document.querySelectorAll('img').forEach(item => { if (item.complete && item.naturalWidth) collect(item.currentSrc || item.src); });
      performance.getEntriesByType('resource').forEach(item => {
        if (['css', 'script', 'link'].includes(item.initiatorType)) collect(item.name);
      });
      const results = await Promise.allSettled([...urls].map(async url => {
        const asset = await fetch(url, { cache: 'reload', credentials: 'same-origin', mode: 'same-origin', redirect: 'error', signal: abort.signal });
        if (!asset.ok) throw new Error('Asset refresh failed');
        await asset.arrayBuffer();
      }));
      const target = new URL(location.href);
      const id = String(Date.now());
      target.searchParams.set('_pf_refresh', id);
      try { sessionStorage.setItem(storageKey, JSON.stringify({ id, partial: results.some(item => item.status === 'rejected') })); } catch { /* Optional success message. */ }
      location.replace(target.href);
    } catch (error) {
      show(error.name === 'AbortError' ? 'La actualización tardó demasiado. Comprueba la conexión e inténtalo de nuevo.' : error.message, true);
      busy = false;
      buttons.forEach(item => { item.disabled = false; item.removeAttribute('aria-busy'); });
    } finally {
      clearTimeout(timeout);
    }
  }));
})();
