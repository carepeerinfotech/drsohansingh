/* Dr. Sohan Singh Eye Hospital: marks the menu item for the page that is open (from the static
   site's js/layout.js; each page's <main data-section> names its top-level menu item), and fills
   in the footer's year. */
(() => {
  const here = location.pathname.replace(/\/+$/, '') || '/';
  const section = document.querySelector('main[data-section]')?.dataset.section;
  document.querySelectorAll('.nav a, .sub a').forEach((a) => {
    if (a.getAttribute('href') === here) a.setAttribute('aria-current', 'page');
  });
  document.querySelectorAll('.nav > ul > li').forEach((li) => {
    const top = li.querySelector('a').getAttribute('href');
    if (li.querySelector('[aria-current]') || top === section) li.classList.add('current');
  });
  const year = document.getElementById('year');
  if (year) year.textContent = new Date().getFullYear();
})();

(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* Navigation */
  const header = $('.header'), burger = $('.burger');
  const setMenu = (open) => {
    header.classList.toggle('open', open);
    document.documentElement.classList.toggle('lock', open);
    burger.setAttribute('aria-expanded', open);
  };
  const closeSubs = (except) => $$('.sub-toggle').forEach((b) => b !== except && b.setAttribute('aria-expanded', 'false'));
  burger.addEventListener('click', () => setMenu(!header.classList.contains('open')));
  $$('.sub-toggle').forEach((b) => b.addEventListener('click', () => {
    closeSubs(b);
    b.setAttribute('aria-expanded', b.getAttribute('aria-expanded') !== 'true');
  }));
  $$('.nav a').forEach((a) => a.addEventListener('click', () => { setMenu(false); closeSubs(); }));
  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    if (header.classList.contains('open')) { setMenu(false); burger.focus(); }
    closeSubs();
  });
  document.addEventListener('click', (e) => { if (!e.target.closest('.has')) closeSubs(); });
  matchMedia('(min-width: 1121px)').addEventListener('change', () => setMenu(false));

  /* Specialities on the home page: a second copy of the cards makes the loop seamless */
  const specs = $('#spec-track'), cards = specs ? [...specs.children] : [];
  if (specs && !calm) {
    cards.forEach((card) => {
      const copy = card.cloneNode(true);
      copy.setAttribute('aria-hidden', 'true');
      $$('a', copy).forEach((a) => { a.tabIndex = -1; });
      specs.append(copy);
    });
    specs.classList.add('run');
  }

  /* Hero banners */
  const hero = $('.hero'), slides = $$('.slide'), dots = $$('.dot'), toggle = $('.toggle');
  if (hero) {
    let at = 0, timer, playing = !calm;
    const show = (n) => {
      at = n % slides.length;
      slides.forEach((s, i) => { s.classList.toggle('on', i === at); s.inert = i !== at; });
      dots.forEach((d, i) => (i === at ? d.setAttribute('aria-current', 'true') : d.removeAttribute('aria-current')));
    };
    const run = () => {
      clearInterval(timer);
      if (playing) timer = setInterval(() => { if (!document.hidden && !hero.matches(':hover, :focus-within')) show(at + 1); }, 7000);
      toggle.classList.toggle('paused', !playing);
      toggle.setAttribute('aria-label', playing ? 'Pause banners' : 'Play banners');
    };
    dots.forEach((d, i) => d.addEventListener('click', () => { show(i); run(); }));
    toggle.addEventListener('click', () => { playing = !playing; run(); });
    run();
  }

  /* Carousels: specialities and patient reviews */
  const slide = (track, dir) => {
    const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
    const step = track.firstElementChild.offsetWidth + gap, max = track.scrollWidth - track.clientWidth;
    let left = track.scrollLeft + dir * step;
    if (dir > 0 && track.scrollLeft > max - 8) left = 0;
    if (dir < 0 && track.scrollLeft < 8) left = max;
    track.scrollTo({ left, behavior: calm ? 'auto' : 'smooth' });
  };
  $$('.arrows').forEach((nav) => {
    const track = document.getElementById(nav.dataset.for);
    if (!track || (track === specs && !calm)) return;
    $$('button', nav).forEach((b) => b.addEventListener('click', () => slide(track, Number(b.dataset.dir))));
  });

  /* Specialities glide without stopping. They wait while a card is pointed at, touched or focused */
  if (specs && !calm) {
    const canHover = matchMedia('(hover: hover)').matches;
    let pos = 0, last = 0, glide = 0, hold = 0, loop = 0, inView = false;
    const measure = () => { loop = specs.children[cards.length].offsetLeft - cards[0].offsetLeft; };
    measure();
    addEventListener('resize', measure);
    new IntersectionObserver(([e]) => { inView = e.isIntersecting; }).observe(specs);
    const frame = (now) => {
      const dt = Math.min(now - last, 50);
      last = now;
      const waiting = now < hold || (canHover && specs.matches(':hover')) || specs.matches(':focus-visible') || $(':focus-visible', specs);
      if (inView && (glide || !waiting)) {
        if (Math.abs(specs.scrollLeft - pos) > 2) pos = specs.scrollLeft;
        let move = waiting ? 0 : dt * (innerWidth > 640 ? .12 : .07);
        if (glide) {
          const part = Math.abs(glide) < 1 ? glide : glide * (1 - Math.exp(-dt / 110));
          glide -= part;
          move += part;
        }
        pos = (pos + move + loop) % loop;
        specs.scrollLeft = pos;
      }
      requestAnimationFrame(frame);
    };
    requestAnimationFrame(frame);
    ['pointerdown', 'touchmove', 'wheel', 'keydown'].forEach((type) => specs.addEventListener(type, (e) => {
      if (type !== 'wheel' || Math.abs(e.deltaX) > Math.abs(e.deltaY)) { hold = performance.now() + 2500; glide = 0; }
    }, { passive: true }));
    $$('.arrows[data-for="spec-track"] button').forEach((b) => b.addEventListener('click', () => {
      hold = 0;
      glide += Number(b.dataset.dir) * (cards[1].offsetLeft - cards[0].offsetLeft);
    }));
  }

  /* Patient reviews move on by themselves until the visitor takes over */
  const quotes = $('#quotes'), words = quotes && quotes.closest('section');
  if (quotes && !calm) {
    const auto = setInterval(() => {
      const r = quotes.getBoundingClientRect();
      if (!document.hidden && r.top < innerHeight && r.bottom > 0 && !words.matches(':hover, :focus-within')) slide(quotes, 1);
    }, 8000);
    ['pointerdown', 'keydown', 'wheel'].forEach((type) => quotes.parentElement.addEventListener(type, (e) => {
      if (type !== 'wheel' || Math.abs(e.deltaX) > Math.abs(e.deltaY)) clearInterval(auto);
    }, { passive: true }));
  }

  /* Counters: count up once when they come into view. The final value stays in the HTML */
  if (!calm) {
    const seen = new IntersectionObserver((entries) => entries.forEach(({ isIntersecting, target }) => {
      if (!isIntersecting) return;
      seen.unobserve(target);
      const text = target.textContent, end = Number(text.replace(/\D/g, '')), from = Number(target.dataset.from || 0);
      const start = performance.now();
      const tick = (time) => {
        const p = Math.min(Math.max((time - start) / 1600, 0), 1);
        if (p === 1) { target.textContent = text; return; }
        const n = Math.round(from + (end - from) * (1 - (1 - p) ** 3));
        target.textContent = (text.includes(',') ? n.toLocaleString('en-IN') : n) + (text.endsWith('+') ? '+' : '');
        requestAnimationFrame(tick);
      };
      requestAnimationFrame(tick);
    }), { threshold: .6 });
    $$('.num').forEach((n) => seen.observe(n));
  }

  /* Machines in the appointment banner: a second copy of the list makes the loop seamless */
  const machines = $('.machines');
  if (machines && !calm) {
    const list = $('ul', machines);
    $$('li', list).forEach((li) => list.appendChild(li.cloneNode(true)).setAttribute('aria-hidden', 'true'));
    machines.classList.add('run');
  }

})();

/* Dr. Sohan Singh Eye Hospital: small helpers for the inner pages.
   Photo viewer (facilities), alumni search, appointment and contact forms. Each runs only on the page that has it. */
(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];

  /* Photo viewer: a larger copy of any photo in .gallery */
  const viewer = $('.viewer');
  if (viewer) {
    const big = $('img', viewer), caption = $('p', viewer);
    $$('.gallery button').forEach((b) => b.addEventListener('click', () => {
      const img = $('img', b);
      big.src = img.src;
      big.alt = img.alt;
      caption.textContent = $('span', b)?.textContent || img.alt;
      viewer.showModal();
    }));
    viewer.addEventListener('click', (e) => { if (e.target === viewer || e.target.closest('.x')) viewer.close(); });
  }

  /* Alumni: filter by name or place */
  const find = $('#find'), people = $$('.alum'), none = $('.no-match');
  if (find) {
    find.addEventListener('input', () => {
      const q = find.value.trim().toLowerCase();
      let shown = 0;
      people.forEach((p) => {
        const hit = !q || p.textContent.toLowerCase().includes(q);
        p.hidden = !hit;
        shown += hit;
      });
      none.style.display = shown ? 'none' : 'block';
    });
  }

  /* Appointment form: the site has no server, so the request opens in the visitor's email app, ready to send */
  const form = $('#appointment-form');
  if (form) {
    const date = form.elements.date;
    date.min = new Date().toISOString().slice(0, 10);
    const pick = new URLSearchParams(location.search);
    ['service', 'doctor'].forEach((k) => { if (pick.get(k)) form.elements[k].value = pick.get(k); });
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      if (!form.reportValidity()) return;
      const f = form.elements;
      const lines = [
        `Name: ${f.name.value}`, `Phone: ${f.phone.value}`, f.email.value && `Email: ${f.email.value}`,
        `Speciality: ${f.service.value}`, `Doctor: ${f.doctor.value}`, f.date.value && `Preferred date: ${f.date.value}`,
        f.message.value && `\nMessage:\n${f.message.value}`,
      ].filter(Boolean);
      location.href = `mailto:info@drsohansingheyehospital.com?subject=${encodeURIComponent(`Appointment request: ${f.name.value}`)}&body=${encodeURIComponent(lines.join('\n'))}`;
      $('.sent', form).hidden = false;
    });
  }

  /* Contact form: opens the visitor's email app with the message filled in */
  const contact = $('#contact-form');
  if (contact) {
    contact.addEventListener('submit', (e) => {
      e.preventDefault();
      if (!contact.reportValidity()) return;
      const f = contact.elements;
      const lines = [`Name: ${f.name.value}`, `Phone: ${f.phone.value}`, f.email.value && `Email: ${f.email.value}`, `About: ${f.topic.value}`, `\nMessage:\n${f.message.value}`].filter(Boolean);
      location.href = `mailto:info@drsohansingheyehospital.com?subject=${encodeURIComponent(`Website message: ${f.topic.value}`)}&body=${encodeURIComponent(lines.join('\n'))}`;
      $('.sent', contact).hidden = false;
    });
  }
})();
