=== Coin Price ===
Contributors: hamid
Tags: gold, coin, price, tgju, chart, history
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 2.1.0
License: GPLv2 or later

Bundled third-party library: Chart.js 4.4.9 (MIT) — https://www.chartjs.org/

مدیریت انواع سکه، ثبت قیمت با تاریخ و ساعت، و نمایش جدول و نمودار.

== Description ==

**بخش مدیریت**

1. **انواع سکه** — نام، تصویر، نوع، وزن، سال ضرب
2. **قیمت‌ها** — ثبت قیمت خرید/فروش برای هر سکه با تاریخ و ساعت، ویرایش و حذف

**فرانت‌اند**

* `[gold_coin_prices]` — جدول آخرین قیمت‌ها
* `[gold_coin_chart]` — نمودار یک سکه (۲۴ ساعت / هفته / ماه / سال)
* `[gold_coin_charts]` — نمودار همه سکه‌ها با یک انتخابگر بازه زمانی

== Installation ==

1. پوشه `coin-price` را در `wp-content/plugins/` کپی کنید
2. افزونه **Coin Price** را فعال کنید
3. از منوی **قیمت سکه → انواع سکه** سکه‌ها را تعریف کنید
4. از **قیمت سکه → قیمت‌ها** برای هر سکه قیمت ثبت کنید
5. شورت‌کدها را در برگه قرار دهید

== Shortcodes ==

`[gold_coin_prices]`

`[gold_coin_chart coin="سکه تمام امامی" period="month"]`

`[gold_coin_charts period="week" columns="2" height="260"]`

== TODO ==

= Features =
* REST API CRUD endpoints for coin types and prices (create, update, delete)
* Auto-fetch prices from TGJU (wp-cron scheduler with API/scraper)
* Gutenberg blocks (alternative to shortcodes)
* Export/Import CSV for prices backup and bulk entry
* WordPress sidebar widget for quick price display
* Price alert notifications (email/webhook when price crosses threshold)

= Performance =
* Object caching via transients for `get_visible_with_prices()` and REST API
* Optimize `get_enabled()` query with `WHERE enabled=1` instead of PHP filter
* Improve year downsampling: use min/max/avg per day instead of last value

= Code Quality =
* Remove redundant change calculation in `Coin_Price_Data`
* Add PHPUnit test suite
* Rate limiting on public REST endpoints

= UX =
* Loading states for charts (spinner/skeleton while fetching)
* Swap price change colors (green=up, red=down — Iranian market convention)
* Inline quick-edit in admin prices table
* Confirm before leaving unsaved bulk price form

== Changelog ==

= 2.1.0 =
* بازطراحی فرانت‌اند: جدول قیمت به کارت‌های شناور و رسپانسیو
* استایل مدرن مالی (Typography، سایه نرم، انیمیشن‌های سبک)
* نمایش واحد پول در سمت چپ عدد در حالت راست‌چین
* دکمه نمودار با وضعیت‌های Hover / باز / بسته
* بهبود نمایش موبایل (stack خرید/فروش در صفحه‌های بسیار کوچک)

= 2.0.0 =
* جداسازی «انواع سکه» و «قیمت‌ها» در پنل مدیریت
* افزودن تصویر و مشخصات فنی سکه
* ثبت قیمت با تاریخ و ساعت و امکان ویرایش

= 1.1.0 =
* تاریخچه قیمت و نمودار

= 1.0.0 =
* نسخه اولیه
