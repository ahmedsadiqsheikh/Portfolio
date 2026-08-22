/* ============================================
   AHMED SHEIKH PORTFOLIO — script.js
   All interactive behaviour (was inline)
============================================ */

const TY_STRINGS = ['Laravel applications', 'REST APIs', 'secure authentication', 'MySQL databases', 'scalable web apps', 'modern websites'];

// ---- PRELOADER ----
window.addEventListener('load', () => {
  setTimeout(() => document.getElementById('preloader').classList.add('out'), 600);
});

// ---- 3D GLOBE (Three.js) ----
(function initGlobe(){
  const canvas = document.getElementById('globeCanvas');
  if(!canvas || typeof THREE === 'undefined') return;

  const SIZE = canvas.parentElement.offsetWidth || 380;

  // Scene Setup
  const scene    = new THREE.Scene();
  const camera   = new THREE.PerspectiveCamera(45, 1, 0.1, 1000);
  camera.position.z = 2.5;

  const renderer = new THREE.WebGLRenderer({ canvas, alpha: true, antialias: true });
  renderer.setSize(SIZE, SIZE);
  renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
  renderer.setClearColor(0x000000, 0);

  // Globe geometry
  const geo = new THREE.SphereGeometry(1, 64, 64);

  // ---- 1. Solid sphere base (dark, slightly transparent) ----
  const baseMat = new THREE.MeshPhongMaterial({
    color: 0x0A0A0A,
    transparent: true,
    opacity: 0.85,
    shininess: 15,
  });
  const baseSphere = new THREE.Mesh(geo, baseMat);
  scene.add(baseSphere);

  // ---- 2. Wireframe overlay (LinkedIn blue) ----
  const wireMat = new THREE.MeshBasicMaterial({
    color: 0x0B3D91,
    wireframe: true,
    transparent: true,
    opacity: 0.18,
  });
  const wireSphere = new THREE.Mesh(geo, wireMat);
  wireSphere.scale.setScalar(1.001);
  scene.add(wireSphere);

  // ---- 3. Dots on surface ----
  const dotCount = 400;
  const dotGeo   = new THREE.BufferGeometry();
  const dotPositions = [];

  for(let i = 0; i < dotCount; i++){
    const phi   = Math.acos(-1 + (2 * i) / dotCount);
    const theta = Math.sqrt(dotCount * Math.PI) * phi;
    const r = 1.01;
    dotPositions.push(
      r * Math.sin(phi) * Math.cos(theta),
      r * Math.sin(phi) * Math.sin(theta),
      r * Math.cos(phi)
    );
  }

  dotGeo.setAttribute('position', new THREE.Float32BufferAttribute(dotPositions, 3));

  const dotMat = new THREE.PointsMaterial({
    color: 0xC68642,
    size: 0.022,
    transparent: true,
    opacity: 0.85,
    sizeAttenuation: true,
  });
  const dots = new THREE.Points(dotGeo, dotMat);
  scene.add(dots);

  // ---- 4. Glowing atmosphere ----
  const atmGeo = new THREE.SphereGeometry(1.12, 32, 32);
  const atmMat = new THREE.MeshBasicMaterial({
    color: 0x0B3D91,
    transparent: true,
    opacity: 0.06,
    side: THREE.BackSide,
  });
  scene.add(new THREE.Mesh(atmGeo, atmMat));

  // ---- 5. Equatorial ring ----
  const ringGeo = new THREE.TorusGeometry(1.15, 0.006, 8, 120);
  const ringMat = new THREE.MeshBasicMaterial({ color: 0xC68642, transparent: true, opacity: 0.4 });
  const ring    = new THREE.Mesh(ringGeo, ringMat);
  ring.rotation.x = Math.PI / 2.5;
  scene.add(ring);

  // ---- 6. Second ring (tilted) ----
  const ring2    = new THREE.Mesh(
    new THREE.TorusGeometry(1.2, 0.004, 8, 120),
    new THREE.MeshBasicMaterial({ color: 0x0B3D91, transparent: true, opacity: 0.25 })
  );
  ring2.rotation.x = Math.PI / 4;
  ring2.rotation.z = Math.PI / 6;
  scene.add(ring2);

  // ---- Lighting ----
  scene.add(new THREE.AmbientLight(0xffffff, 0.4));
  const dirLight = new THREE.DirectionalLight(0xC68642, 0.7);
  dirLight.position.set(3, 2, 5);
  scene.add(dirLight);
  const dirLight2 = new THREE.DirectionalLight(0x0B3D91, 0.5);
  dirLight2.position.set(-3, -2, -5);
  scene.add(dirLight2);

  // ---- Group for rotation ----
  const globeGroup = new THREE.Group();
  globeGroup.add(baseSphere, wireSphere, dots, ring, ring2);
  // atmGeo is added to scene separately
  scene.add(globeGroup);

  // ---- Animation loop (calm; respects reduced motion) ----
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  let frame = 0;
  function animate(){
    requestAnimationFrame(animate);
    frame++;
    if(!reduceMotion){
      globeGroup.rotation.y += 0.002;
      ring2.rotation.z      += 0.0006;
    }
    renderer.render(scene, camera);
  }
  animate();

  // ---- Resize handler ----
  window.addEventListener('resize', () => {
    const s = canvas.parentElement.offsetWidth || 380;
    renderer.setSize(s, s);
  });
})();

// ---- TYPING EFFECT ----
(function(){
  const el = document.getElementById('tyText');
  if(!el) return;
  let ci=0, chi=0, del=false;
  function type(){
    const cur = TY_STRINGS[ci];
    if(del){ el.textContent = cur.substring(0,chi-1); chi--; }
    else   { el.textContent = cur.substring(0,chi+1); chi++; }
    let spd = del ? 50 : 95;
    if(!del && chi===cur.length){ spd=2200; del=true; }
    else if(del && chi===0){ del=false; ci=(ci+1)%TY_STRINGS.length; spd=250; }
    setTimeout(type, spd);
  }
  setTimeout(type, 1000);
})();

// ---- COUNTER ANIMATION ----
function animCounters(){
  document.querySelectorAll('.hs-num[data-n]').forEach(el => {
    const target = parseInt(el.dataset.n);
    const prefix = el.dataset.prefix || '';
    const suffix = el.dataset.suffix || '+';
    let cur = 0;
    const step = Math.ceil(target/50);
    const t = setInterval(() => {
      cur = Math.min(cur+step, target);
      el.textContent = prefix + Number(cur).toLocaleString('en-US') + suffix;
      if(cur >= target) clearInterval(t);
    }, 35);
  });
}
let countersRun = false;
const counterObs = new IntersectionObserver(entries => {
  entries.forEach(e => { if(e.isIntersecting && !countersRun){ countersRun=true; animCounters(); } });
}, {threshold:0.5});
const heroSection = document.getElementById('home');
if(heroSection) counterObs.observe(heroSection);

// ---- SCROLL ANIMATIONS ----
const fadeObs = new IntersectionObserver(entries => {
  entries.forEach(e => { if(e.isIntersecting){ e.target.classList.add('visible'); } });
}, {threshold:0.12});
document.querySelectorAll('.fade-up').forEach(el => fadeObs.observe(el));

// ---- SKILL BAR ANIMATION ----
const skillObs = new IntersectionObserver(entries => {
  entries.forEach(e => {
    if(e.isIntersecting){
      e.target.querySelectorAll('.sk-fill').forEach(bar => bar.style.width = bar.dataset.w + '%');
      skillObs.unobserve(e.target);
    }
  });
},{threshold:0.3});
const sg = document.getElementById('skillsGrid');
if(sg) skillObs.observe(sg);

// ---- NAVBAR SCROLL + READING PROGRESS + SCROLL % ----
const nav = document.getElementById('navbar');
const sections = document.querySelectorAll('section[id]');
const spFill = document.getElementById('spFill');
const spBar = document.getElementById('scrollProgress');
const spPct = document.getElementById('spPct');
const spPill = document.getElementById('spPill');
const btRing = document.getElementById('btRing');
const backTopWrap = document.getElementById('backTopWrap');
let scrollTicking = false;

function onScroll(){
  const sy = scrollY;
  const docH = document.documentElement.scrollHeight - window.innerHeight;
  const pct = docH > 0 ? Math.min(100, Math.round((sy / docH) * 100)) : 0;

  // sticky navbar + premium shadow
  nav.classList.toggle('stuck', sy > 80);

  // reading progress bar
  if(spBar && spFill){
    spFill.style.width = pct + '%';
    spBar.classList.toggle('show', sy > 40);
  }

  // scroll percentage pill + back-to-top progress ring
  if(spPct) spPct.textContent = pct;
  if(spPill) spPill.classList.toggle('show', sy > 80);
  if(btRing) btRing.style.background = 'conic-gradient(var(--cyan) ' + (pct * 3.6) + 'deg, var(--ring-track) ' + (pct * 3.6) + 'deg)';

  // back to top visibility
  if(backTopWrap) backTopWrap.classList.toggle('show', sy > 400);

  // active nav (scrollspy)
  let cur='';
  sections.forEach(s => { if(sy >= s.offsetTop - 110) cur = s.id; });
  document.querySelectorAll('.nav-links a').forEach(a => {
    a.classList.toggle('active', a.getAttribute('href') === '#'+cur);
  });

  scrollTicking = false;
}
window.addEventListener('scroll', () => {
  if(!scrollTicking){ scrollTicking = true; requestAnimationFrame(onScroll); }
}, { passive: true });
onScroll(); // initial state

// ---- HAMBURGER ----
const hamburger = document.getElementById('hamburger');
const navLinks = document.getElementById('navLinks');
function setMenuState(open){
  navLinks.classList.toggle('open', open);
  hamburger.setAttribute('aria-expanded', String(open));
  hamburger.setAttribute('aria-label', open ? 'Close menu' : 'Menu');
}
hamburger.addEventListener('click', () => setMenuState(!navLinks.classList.contains('open')));
document.querySelectorAll('.nav-links a').forEach(a => a.addEventListener('click', () => setMenuState(false)));

// ---- KEYBOARD NAVIGATION (↑ ↓ / j k / Home / End) ----
function goToSection(dir){
  const ids = Array.from(sections).map(s => s.id);
  const sy = scrollY + 130;
  let idx = ids.length - 1;
  sections.forEach((s, i) => { if(sy >= s.offsetTop) idx = i; });
  const next = Math.max(0, Math.min(ids.length - 1, idx + dir));
  document.getElementById(ids[next]).scrollIntoView({ behavior: 'smooth' });
}
document.addEventListener('keydown', e => {
  if(e.key === 'Escape'){ setMenuState(false); return; }
  const tag = (e.target.tagName || '').toLowerCase();
  if(tag === 'input' || tag === 'textarea' || tag === 'select' || e.target.isContentEditable) return;
  if(e.key === 'ArrowDown' || e.key === 'j'){ e.preventDefault(); goToSection(1); }
  else if(e.key === 'ArrowUp' || e.key === 'k'){ e.preventDefault(); goToSection(-1); }
  else if(e.key === 'Home'){ e.preventDefault(); window.scrollTo({ top: 0, behavior: 'smooth' }); }
  else if(e.key === 'End'){ e.preventDefault(); window.scrollTo({ top: document.body.scrollHeight, behavior: 'smooth' }); }
});

// ---- BACK TO TOP ----
document.getElementById('backTop').addEventListener('click', () => window.scrollTo({top:0,behavior:'smooth'}));

// ---- RESUME PREVIEW MODAL ----
const resumeModal = document.getElementById('resumeModal');
let resumeFrameLoaded = false;

function openResumePreview(){
  if(!resumeModal) return;
  const frame = resumeModal.querySelector('iframe');
  if(frame && !resumeFrameLoaded){ frame.src = frame.dataset.src; resumeFrameLoaded = true; }
  resumeModal.hidden = false;
  document.body.classList.add('modal-open');
  const close = resumeModal.querySelector('.rm-close');
  if(close) close.focus();
}
function closeResumePreview(){
  if(!resumeModal) return;
  resumeModal.hidden = true;
  document.body.classList.remove('modal-open');
}

document.querySelectorAll('[data-preview-resume]').forEach(btn => {
  btn.addEventListener('click', openResumePreview);
});
document.querySelectorAll('.resume-modal [data-rm-close]').forEach(el => {
  el.addEventListener('click', closeResumePreview);
});
// Close on Escape
if(resumeModal){
  document.addEventListener('keydown', e => {
    if(e.key === 'Escape' && !resumeModal.hidden) closeResumePreview();
  });
}

// ---- SMOOTH SCROLL ----
document.querySelectorAll('a[href^="#"]').forEach(a => {
  a.addEventListener('click', e => {
    const target = document.querySelector(a.getAttribute('href'));
    if(target){ e.preventDefault(); target.scrollIntoView({behavior:'smooth'}); }
  });
});

// ---- SKILL FILTER ----
$(document).on('click', '.sf-btn', function(){
  const f = $(this).data('f');
  $('.sf-btn').removeClass('active'); $(this).addClass('active');
  if(f==='all') $('.skill-card').show();
  else $('.skill-card').each(function(){ $(this).data('cat')===f ? $(this).show() : $(this).hide(); });
  // Re-trigger skill bars
  document.querySelectorAll('.sk-fill').forEach(bar => { bar.style.width='0'; setTimeout(()=>bar.style.width=bar.dataset.w+'%',100); });
});

// ---- PROJECT FILTER ----
$(document).on('click', '.pf-btn', function(){
  const f = $(this).data('pf');
  $('.pf-btn').removeClass('active'); $(this).addClass('active');
  if(f==='all') $('.proj-card').show();
  else $('.proj-card').each(function(){ $(this).data('pc')===f ? $(this).show() : $(this).hide(); });
});

// ---- CONTACT FORM (PHP backend: contact.php) ----
// Stamp the anti-spam time-trap field with the page-load timestamp (unix seconds).
// contact.php rejects submissions faster than a few seconds (instant bots).
(function(){
  const ts = document.getElementById('cfTs');
  if(ts) ts.value = Math.floor(Date.now() / 1000);
})();

$('#cForm').on('submit', function(e){
  e.preventDefault();
  const name = $('#cf-name').val().trim();
  const email = $('#cf-email').val().trim();
  const subject = $('#cf-subject').val().trim();
  const msg = $('#cf-message').val().trim();
  const botcheck = $('input[name="botcheck"]').is(':checked') ? 'on' : '';
  const cfTs = $('#cfTs').val();
  const alert$ = $('#contactAlert');
  const btnTxt = $('#cfBtnText');
  const btnLd = $('#cfBtnLoad');

  alert$.hide().removeClass('ok err');

  if(!name||!email||!subject||!msg){ alert$.addClass('err').text('⚠️ Please fill all required fields.').show(); return; }
  if(!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)){ alert$.addClass('err').text('⚠️ Enter a valid email address.').show(); return; }

  btnTxt.hide(); btnLd.show(); $('#cfBtn').prop('disabled',true);

  fetch('contact.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
    body: JSON.stringify({
      botcheck: botcheck,
      cf_ts: cfTs,
      name: name,
      email: email,
      subject: subject,
      message: msg
    })
  })
    .then(res => res.json().catch(() => ({ success:false, message:'Unexpected server response.' })))
    .then(data => {
      if(data.success){
        alert$.addClass('ok').html('✅ Message sent! I will get back to you within 24 hours.').show();
        this.reset();
        setTimeout(()=>alert$.fadeOut(400), 6000);
      }else{
        alert$.addClass('err').text('⚠️ ' + (data.message || 'Could not send the message — please try again.')).show();
      }
    })
    .catch(() => {
      alert$.addClass('err').text('⚠️ Network error — please try again or email me directly at ahmedsadiq2505b@aptechsite.net.').show();
    })
    .finally(() => {
      btnTxt.show(); btnLd.hide(); $('#cfBtn').prop('disabled',false);
    });
});

// ---- CASE STUDY ACCORDION ----
document.querySelectorAll('.cs-toggle').forEach(btn => {
  btn.addEventListener('click', () => {
    const panel = btn.nextElementSibling;
    const willOpen = !panel.classList.contains('open');
    // close any other open case studies first
    document.querySelectorAll('.cs-toggle.open').forEach(other => {
      if(other !== btn){ other.classList.remove('open'); other.nextElementSibling.classList.remove('open'); other.setAttribute('aria-expanded','false'); }
    });
    btn.classList.toggle('open', willOpen);
    panel.classList.toggle('open', willOpen);
    btn.setAttribute('aria-expanded', String(willOpen));
  });
});

// ---- GITHUB STATS (live via GitHub API) ----
(function(){
  const ghNumEls = {
    repos:     document.querySelector('[data-gh="repos"]'),
    stars:     document.querySelector('[data-gh="stars"]'),
    followers: document.querySelector('[data-gh="followers"]')
  };
  const ghLangsEl = document.getElementById('ghLangs');
  if(!ghNumEls.repos || !ghLangsEl) return;

  const GH_USER = 'ahmedsadiqsheikh';
  const LANG_META = {
    'HTML':       { icon: 'devicon-html5-plain colored',      color: '#e34c26' },
    'CSS':        { icon: 'devicon-css3-plain colored',       color: '#563d7c' },
    'JavaScript': { icon: 'devicon-javascript-plain colored', color: '#f1e05a' },
    'PHP':        { icon: 'devicon-php-plain colored',        color: '#4F5D95' },
    'SCSS':       { icon: 'devicon-sass-plain colored',       color: '#c6538c' },
    'Sass':       { icon: 'devicon-sass-plain colored',       color: '#c6538c' },
    'MySQL':      { icon: 'devicon-mysql-original colored',   color: '#4479a1' },
    'Python':     { icon: 'devicon-python-plain colored',     color: '#3572A5' }
  };

  function animateNum(el, target){
    let cur = 0;
    const step = Math.max(1, Math.round(target / 40));
    const t = setInterval(() => {
      cur = Math.min(cur + step, target);
      el.textContent = cur;
      if(cur >= target) clearInterval(t);
    }, 25);
  }

  async function loadGitHub(){
    try{
      const [userRes, reposRes] = await Promise.all([
        fetch('https://api.github.com/users/' + GH_USER),
        fetch('https://api.github.com/users/' + GH_USER + '/repos?per_page=100&sort=updated')
      ]);
      if(!userRes.ok || !reposRes.ok) throw new Error('GitHub API error');
      const user  = await userRes.json();
      const repos = await reposRes.json();

      // Stat tiles
      const stars = repos.reduce((s, r) => s + (r.stargazers_count || 0), 0);
      animateNum(ghNumEls.repos,     user.public_repos || repos.length || 0);
      animateNum(ghNumEls.stars,     stars);
      animateNum(ghNumEls.followers, user.followers || 0);

      // Top languages via per-repo byte counts
      const langBytes = {};
      const langRepos = repos.filter(r => r.language);
      await Promise.all(langRepos.map(async r => {
        try{
          const res = await fetch('https://api.github.com/repos/' + GH_USER + '/' + r.name + '/languages');
          if(!res.ok) return;
          const langs = await res.json();
          for(const lang in langs) langBytes[lang] = (langBytes[lang] || 0) + langs[lang];
        }catch(e){}
      }));

      // Fallback: use repo-level language if byte data is empty
      if(Object.keys(langBytes).length === 0){
        langRepos.forEach(r => { langBytes[r.language] = (langBytes[r.language] || 0) + 1; });
      }

      const total  = Object.values(langBytes).reduce((a,b) => a+b, 0);
      const sorted = Object.entries(langBytes).sort((a,b) => b[1]-a[1]).slice(0,6);

      if(sorted.length === 0){
        ghLangsEl.innerHTML = '<div class="gh-lang-loading">No public language data yet.</div>';
        return;
      }

      ghLangsEl.innerHTML = sorted.filter(([, bytes]) => (bytes / total) >= 0.01).map(([lang, bytes]) => {
        const pct  = Math.round((bytes / total) * 100);
        const meta = LANG_META[lang] || { icon: 'fas fa-code', color: '#C68642' };
        return '<div class="gh-lang">' +
          '<div class="gh-lang-top"><i class="' + meta.icon + '"></i><span class="gh-lang-name">' + lang + '</span><span class="gh-lang-pct">' + pct + '%</span></div>' +
          '<div class="gh-lang-bar"><div class="gh-lang-fill" style="background:' + meta.color + '" data-w="' + pct + '"></div></div>' +
        '</div>';
      }).join('');

      // Animate bars after render
      setTimeout(() => {
        document.querySelectorAll('.gh-lang-fill').forEach(bar => { bar.style.width = bar.dataset.w + '%'; });
      }, 120);
    }catch(err){
      ghLangsEl.innerHTML = '<div class="gh-lang-loading">Could not load GitHub stats — check connection or API rate limit.</div>';
    }
  }

  // Load when the section becomes visible
  const ghSection = document.getElementById('github');
  if(ghSection){
    const ghObs = new IntersectionObserver(entries => {
      entries.forEach(e => { if(e.isIntersecting){ loadGitHub(); ghObs.disconnect(); } });
    }, {threshold: 0.2});
    ghObs.observe(ghSection);
  }
})();

// ---- FOOTER YEAR ----
document.getElementById('fyear').textContent = new Date().getFullYear();
