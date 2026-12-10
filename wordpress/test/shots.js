// Snímky obrazovky hlavních stránek (desktop a mobil) do screenshots/
const { chromium, devices } = require('playwright');
const B = process.argv[2];
const pages = {
  uvod: '/', kraj: '/kam-na-vylet/praha/', detail: '/kam-na-vylet/stredni-cechy/hrad-karlstejn-narodni-kulturni-pamatka-nkp/',
  tema: '/co-delat/mesta-a-obce/', ubytovani: '/ubytovani/', dovolena: '/dovolena/', mapa: '/mapa/', kontakt: '/kontakt/', '404': '/neexistuje/',
};
(async () => {
  require('fs').mkdirSync('screenshots', { recursive: true });
  const br = await chromium.launch();
  for (const [mode, opts] of [['pc', { viewport: { width: 1366, height: 900 } }], ['mobil', devices['iPhone 13']]]) {
    const ctx = await br.newContext(opts);
    const p = await ctx.newPage();
    const errs = [];
    p.on('pageerror', e => errs.push(e.message));
    for (const [n, u] of Object.entries(pages)) {
      await p.goto(B + u, { waitUntil: 'networkidle' }).catch(() => {});
      await p.waitForTimeout(500);
      await p.screenshot({ path: `screenshots/${n}-${mode}.png`, fullPage: n !== 'mapa' });
    }
    if (errs.length) console.log('JS chyby:', errs);
    await ctx.close();
  }
  await br.close();
})();
