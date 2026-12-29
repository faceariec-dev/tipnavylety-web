// Návštěvy webu a snímky přehledu pro statistiky.sh. Použití: node statistiky.js http://adresa lide|navrat|snimky
const { chromium, devices } = require('playwright');
const [B, akce] = process.argv.slice(2);
const PC = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36';

(async () => {
  const br = await chromium.launch();
  const clovek = async (opts = {}) => {
    const ctx = await br.newContext({ userAgent: PC, ...opts });
    // Plugin automatizované prohlížeče nepočítá, test se proto musí tvářit jako člověk.
    await ctx.addInitScript(() => Object.defineProperty(Navigator.prototype, 'webdriver', { get: () => false }));
    return ctx;
  };
  const jdi = async (ctx, cesta, referer) => {
    const p = await ctx.newPage();
    const chyby = [];
    p.on('pageerror', e => chyby.push(e.message));
    await p.goto(B + cesta, { waitUntil: 'load', referer });
    await p.waitForTimeout(2500);
    await p.close();
    if (chyby.length) { console.log('JS chyby:', cesta, chyby); process.exitCode = 1; }
  };
  const prihlas = async ctx => {
    const p = await ctx.newPage();
    await p.goto(B + '/wp-login.php');
    await p.fill('#user_login', 'test');
    await p.fill('#user_pass', process.env.HESLO);
    await Promise.all([p.waitForURL('**/wp-admin/**'), p.click('#wp-submit')]);
    return p;
  };

  if (akce === 'lide') {
    const pc = await clovek();
    await jdi(pc, '/', 'https://www.google.com/');
    await jdi(pc, '/kam-na-vylet/', B + '/');
    await jdi(pc, '/?s=hrad', B + '/');
    await jdi(pc, '/tahle-stranka-neexistuje/', B + '/');
    const mobil = await clovek(devices['iPhone 13']);
    await jdi(mobil, '/kontakt/?fbclid=abc');
    // robot a správce webu (i po odhlášení) se počítat nemají
    await jdi(await clovek({ userAgent: 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)' }), '/');
    const spravce = await clovek({ userAgent: PC + ' Edg/140.0.0.0' });
    await prihlas(spravce);
    await jdi(spravce, '/');
    await spravce.clearCookies({ name: /^wordpress/ });
    await jdi(spravce, '/');
  } else if (akce === 'navrat') {
    await jdi(await clovek(), '/kontakt/');
  } else {
    for (const [mode, opts] of [['pc', { viewport: { width: 1366, height: 900 } }], ['mobil', devices['iPhone 13']]]) {
      const p = await prihlas(await clovek({ ...opts, userAgent: opts.userAgent || PC }));
      if (mode === 'pc') {
        const box = p.locator('#tvs');
        await box.waitFor();
        await box.screenshot({ path: 'screenshots/statistiky-nastenka-pc.png' });
      }
      await p.goto(B + '/wp-admin/admin.php?page=tvs&dni=30');
      await p.waitForSelector('.tvs-chart');
      await p.screenshot({ path: `screenshots/statistiky-${mode}.png`, fullPage: true });
      const siroke = await p.evaluate(() => document.documentElement.scrollWidth - innerWidth);
      if (siroke > 1) { console.log('CHYBA přehled přetéká do šířky:', mode, siroke); process.exitCode = 1; }
    }
  }
  await br.close();
})().catch(e => { console.error(e); process.exit(1); });
