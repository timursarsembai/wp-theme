// Тоггл мобильного меню
document.addEventListener('DOMContentLoaded', () => {
  const nav = document.querySelector('.site-nav');
  if (!nav) return;
  const toggle = nav.querySelector('.nav-toggle');
  const menu = nav.querySelector('#primary-menu');
  if (toggle && menu) {
    toggle.addEventListener('click', () => {
      const expanded = toggle.getAttribute('aria-expanded') === 'true';
      toggle.setAttribute('aria-expanded', String(!expanded));
      menu.classList.toggle('is-open');
    });
  }
  menu?.querySelectorAll('li.menu-item-has-children > a, li.has-children > a').forEach(link => {
    link.addEventListener('click', (e) => {
      if (window.matchMedia('(max-width: 768px)').matches) {
        const li = link.parentElement;
        if (li && li.querySelector('ul')) {
          e.preventDefault();
          li.classList.toggle('open');
        }
      }
    });
    link.addEventListener('keydown', (e) => {
      if ((e.key === 'Enter' || e.key === ' ') && window.matchMedia('(max-width: 768px)').matches) {
        const li = link.parentElement;
        if (li && li.querySelector('ul')) {
          e.preventDefault();
          li.classList.toggle('open');
        }
      }
    });
  });
});

// Пагинация по H2 через AJAX (single.php)
document.addEventListener('DOMContentLoaded', () => {
  const container = document.querySelector('.entry-content-paged');
  if (!container) return;

  const postId = parseInt(container.getAttribute('data-post-id'), 10);
  let slugs; let titles;
  try {
    slugs = JSON.parse(container.getAttribute('data-slugs'));
    titles = JSON.parse(container.getAttribute('data-titles'));
  } catch (e) {
    return;
  }
  if (!Array.isArray(slugs) || slugs.length < 2) return;

  const pagesWrap = container.querySelector('.entry-pages');
  const pagination = container.querySelector('.entry-pagination');
  if (!pagesWrap || !pagination) return;

  const header = document.querySelector('.site-header');
  const getHeaderOffset = () => header ? header.getBoundingClientRect().height : 0;

  const buildPagination = () => {
    pagination.innerHTML = '';
    const list = document.createElement('div');
    list.className = 'entry-pagination__list';
    slugs.forEach((slug, idx) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'entry-pagination__btn';
      btn.setAttribute('data-slug', slug);
      btn.setAttribute('aria-controls', 'entry-page-'+slug);
      btn.textContent = String(idx + 1);
      btn.addEventListener('click', () => activate(slug, true));
      list.appendChild(btn);
    });
    pagination.appendChild(list);
    pagination.setAttribute('role', 'navigation');
  };

  const setActiveBtn = (slug) => {
    pagination.querySelectorAll('.entry-pagination__btn').forEach(b => {
      b.classList.toggle('is-active', b.getAttribute('data-slug') === slug);
      if (b.classList.contains('is-active')) b.setAttribute('aria-current', 'page');
      else b.removeAttribute('aria-current');
    });
  };

  const showSection = (slug) => {
    pagesWrap.querySelectorAll('.entry-page').forEach(page => {
      page.classList.add('is-hidden');
    });
    const target = pagesWrap.querySelector('.entry-page[data-slug="'+slug+'"]');
    if (target) {
      target.classList.remove('is-hidden');
      return target;
    }
    return null;
  };

  const scrollToHeading = (pageEl) => {
    if (!pageEl) return;
    const h2 = pageEl.querySelector('h2');
    const target = h2 || pageEl;
    const offset = getHeaderOffset() + 12;
    const top = target.getBoundingClientRect().top + window.scrollY - offset;
    window.scrollTo({ top, behavior: 'smooth' });
  };

  const activate = (slug, updateHash) => {
    setActiveBtn(slug);
    const page = showSection(slug);
    if (page) {
      scrollToHeading(page);
    }
    if (updateHash) {
      const url = new URL(window.location.href);
      url.hash = slug;
      history.replaceState(null, '', url.toString());
    }
  };

  const indexOfSlug = (slug) => slugs.indexOf(slug);
  const activateByIndex = (i) => {
    if (i < 0 || i >= slugs.length) return;
    activate(slugs[i], true);
  };
  pagination.addEventListener('keydown', (e) => {
    const active = pagination.querySelector('.entry-pagination__btn.is-active');
    const idx = active ? indexOfSlug(active.getAttribute('data-slug')) : 0;
    if (e.key === 'ArrowRight') { e.preventDefault(); activateByIndex(idx+1); }
    if (e.key === 'ArrowLeft') { e.preventDefault(); activateByIndex(idx-1); }
  });

  buildPagination();
  
  // Определить начальную секцию (из хеша или первая)
  const initialSlug = window.location.hash ? window.location.hash.replace('#','') : slugs[0];
  const isFirstSection = initialSlug === slugs[0];
  
  // Скрыть все секции кроме начальной (прогрессивное улучшение)
  pagesWrap.querySelectorAll('.entry-page').forEach(page => {
    const slug = page.getAttribute('data-slug');
    if (slug !== initialSlug) {
      page.classList.add('is-hidden');
    }
  });
  
  // Активировать начальную секцию без прокрутки, если это первая секция при загрузке
  setActiveBtn(initialSlug);
  if (!isFirstSection) {
    // Если из хеша открыта НЕ первая секция — прокрутить
    const page = pagesWrap.querySelector('.entry-page[data-slug="'+initialSlug+'"]');
    if (page) scrollToHeading(page);
  }

  // Клики по TOC ссылкам на H2 переключают пагинацию
  document.querySelectorAll('.entry-toc__link[data-toc-slug]').forEach(link => {
    link.addEventListener('click', (e) => {
      e.preventDefault();
      const slug = link.getAttribute('data-toc-slug');
      if (slug && slugs.includes(slug)) {
        activate(slug, true);
      }
    });
  });
});
