/**
 * آزمونِ دیداریِ صفحه‌ی اصلی — همان چیزهایی که صاحب فروشگاه با اسکرین‌شات
 * خبر می‌داد، حالا پیش از رسیدن به سایت قرمز می‌شوند:
 *  • روی گوشی و دسکتاپ هیچ اسکرولِ افقی نیست.
 *  • کارت‌های «آیفون نو» و «آیفون کارکرده» هستند — حتی وقتی «تلفن همراه»
 *    دسته‌ی پیش‌فرضِ ووکامرس است (مهر ۱۴۰۵ همین آن‌ها را برد).
 *  • ردیف‌ها به همان ترتیبِ تنظیمات‌اند؛ لوازم جانبی یک کراسول با دکمه‌ی زیردسته‌ها.
 *  • خطِ وضعیت («کارکرده · آبی») زیرِ نامِ گوشی هست؛ هیچ ردیفی خالی نیست.
 *  • کالای ناموجود در ردیف‌ها نیست (صفحه‌اش در سایت می‌ماند، ولی صفحه‌ی اصلی فقط خریدنی‌ها).
 *  • کارکرده‌ی ۱۴ به بالا ردیفِ بالا، ۱۳ و پایین‌تر ردیفِ زیرش.
 *  • خطای جاوااسکریپت نیست.
 */
import { chromium } from 'playwright'
import fs from 'node:fs'

const [file, outDir] = process.argv.slice(2)
const expect = JSON.parse(fs.readFileSync(file + '.expect.json', 'utf8'))
const fail = []
const check = (ok, msg) => { if (!ok) fail.push(msg) }

const titleOf = (l) => (l.mode === 'older' ? `${l.cat} — مدل‌های قدیمی‌تر` : l.cat)
const wantTitles = expect.lines.map(titleOf)

const browser = await chromium.launch()
for (const [name, width, height] of [['mobile', 390, 844], ['desktop', 1280, 900]]) {
  const page = await browser.newPage({ viewport: { width, height }, deviceScaleFactor: 1 })
  const errors = []
  page.on('pageerror', (e) => errors.push(String(e)))
  await page.goto('file://' + file)
  // content-visibility: تا آخر برو تا همه رسم شوند
  await page.evaluate(async () => {
    for (let y = 0; y < document.body.scrollHeight; y += 600) { window.scrollTo(0, y); await new Promise((r) => setTimeout(r, 20)) }
    window.scrollTo(0, 0)
  })

  const sw = await page.evaluate(() => document.documentElement.scrollWidth)
  check(sw <= width, `${name}: اسکرولِ افقی (${sw} > ${width})`)

  const cards = await page.$$eval('.st-cat-name', (els) => els.map((e) => e.textContent.trim()))
  for (const c of ['آیفون نو', 'آیفون کارکرده', 'ایرپاد']) check(cards.includes(c), `${name}: کارتِ «${c}» نیست (${cards.join('، ')})`)

  const titles = await page.$$eval('.st-pr-wrapper:not(.stlh-tl-band):not(.stlh-tb-wrap) .st-sec-title h2', (els) => els.map((e) => e.textContent.trim()))
  check(
    JSON.stringify(titles.slice(0, wantTitles.length)) === JSON.stringify(wantTitles),
    `${name}: ترتیبِ ردیف‌ها\n  آمد:  ${titles.join(' | ')}\n  باید: ${wantTitles.join(' | ')}`,
  )

  const empty = await page.$$eval('.st-pr-row', (rows) => rows.filter((r) => !r.querySelector('.st-pr-card')).length)
  check(empty === 0, `${name}: ${empty} ردیفِ خالی`)

  const acc = page.locator('section.st-pr-wrapper', { has: page.locator('h2', { hasText: /^لوازم جانبی$/ }) })
  check((await acc.count()) === 1, `${name}: بخشِ «لوازم جانبی» یکی نیست`)
  check((await acc.locator('.st-pr-row').count()) === 1, `${name}: لوازم جانبی باید یک کراسول باشد`)
  check((await acc.locator('.st-subcat').count()) >= 2, `${name}: دکمه‌ی زیردسته‌ها نیست`)

  const specs = await page.$$eval('.st-pr-spec', (els) => els.map((e) => e.textContent.trim()))
  check(specs.some((s) => s.includes('کارکرده') && s.includes('آبی')), `${name}: خطِ «کارکرده · آبی» زیرِ نام نیست`)

  const names = await page.$$eval('.st-pr-name', (els) => els.map((e) => e.textContent))
  check(!names.some((n) => n.includes('فروخته‌شده')), `${name}: کالای ناموجود در ردیف‌ها آمد`)

  // صاحب فروشگاه (۲۱ مهر ۱۴۰۵): کارکرده‌ی ۱۴ به بالا ردیفِ بالا، ۱۳ و پایین‌تر ردیفِ زیرش (`recent_from`)
  const rowNames = async (title) =>
    page
      .locator('section.st-pr-wrapper', { has: page.locator('h2', { hasText: new RegExp(`^${title}$`) }) })
      .locator('.st-pr-name')
      .allTextContents()
  const gen = (n) => Number((n.match(/آیفون\s+(\d+)/) || [])[1] || 0)
  const top = await rowNames('آیفون کارکرده')
  const low = await rowNames('آیفون کارکرده — مدل‌های قدیمی‌تر')
  check(top.length > 0 && top.every((n) => gen(n) >= 14), `${name}: ردیفِ بالای کارکرده فقط ۱۴ به بالا — آمد: ${top.join('، ')}`)
  check(low.length > 0 && low.every((n) => gen(n) < 14), `${name}: ردیفِ زیرینِ کارکرده ۱۳ و پایین‌تر — آمد: ${low.join('، ')}`)

  // صاحب فروشگاه با عکس (۱۷ آبان): تخفیفِ کارت قرصِ قرمز کنارِ قیمتِ قبلی، نه «۶٪»ِ سیاه
  const off = page.locator('.st-pr-card .st-off').first()
  check((await off.count()) === 1, `${name}: قرصِ تخفیفِ کارت نیست`)
  if (await off.count()) {
    const bg = await off.evaluate((e) => getComputedStyle(e).backgroundColor)
    check(bg === 'rgb(220, 38, 38)', `${name}: قرصِ تخفیف قرمز نیست (${bg})`)
  }
  check(errors.length === 0, `${name}: خطای جاوااسکریپت: ${errors.join(' / ')}`)
  if (outDir) await page.screenshot({ path: `${outDir}/home-${name}.png`, fullPage: true })
  await page.close()
}
await browser.close()

if (fail.length) {
  console.error('✖ آزمونِ دیداری:\n' + fail.map((f) => '  - ' + f).join('\n'))
  process.exit(1)
}
console.log('✔ آزمونِ دیداری: گوشی و دسکتاپ درست‌اند')
