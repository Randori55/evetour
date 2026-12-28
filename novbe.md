# Icra novbesi

## Ayrica production bucket-in ayrilmasi

- [Davam edir] Sebeb: production servisinin `EVE_S3_*` deyishenleri staging bucket-in ayni credential-lari idi; iki environment eyni real bucket-e yazirdi. Railway bucket resurslari env-scoped-dir.
- [Tamamlandi] CLI inventari: staging-de `evetour-uploads` (bucket ID `e1ca1be6-707d-4322-ba1e-a4e651ad3c4d`, region `sjc`, 5 obyekt); production-da bucket yox idi.
- [Xeta / qeyd] Ilk `bucket list` cagrisi CLI bu subcommand ucun `--project` parametrini qebul etmediyi ucun ugursuz oldu; linked project ile parametrsiz list ugurla isledi. Qaldigim merhele: production bucket yarat, production S3 deyishenlerini yalniz hemin bucket-e bagla, evvel staging bucket-e yazilmis production sekillerini lazim olarsa bir defe kocur, sonra live upload yoxla.
- [Xeta / qaldigim yer] Bucket kopiyasinin ilk cÉ™hdi bir object key-in merhelede yoxlanan `reviews|tours|hero` patternine uygun olmamasi sebebi ile dayandi; source bucket-den hec ne silinmedi, prod bucket-e copy edilmedi. Indi object key-lari inventar et; hamisini eyni original key ile kocur, source-a toxunma.
- [Xeta / qeyd] Obekt siyahisi ucun qisa PHP skripti `docker compose run` buildsiz cagrildigi ucun konteyner image-inda olmadigindan acilmadi. Fayl temizlendi; yeniden build ederek list etmek lazimdir.
- [Tamamlandi] Bucket inventari gosterdi ki, pattern xaricindeki yeganÉ™ obyekt `Test/` bos folder markeridir (0 bytes); 4 real fayl `hero/hero_2.jpg`, `_3.jpg`, `_4.png`, `_5.jpg` formatindadir. HeÃ§ bir mÉ™nbÉ™ faylÄ± silinmÉ™yib.
- [Tamamlandi] Ayrica `evetour-uploads-production` bucket-i production environment-de yaradildi (region `sjc`, ID `44cb4c5b-f2af-4466-bb8c-6751dfae27b3`).
- [Tamamlandi] DÃ¶rd hero fayli original key ve eyni content ile production bucket-e kocurulub: 4,890,669 byte; SHA-256 yoxlamalari kecdi. Staging bucket-deki fayllar saxlanilib.
- [Tamamlandi] Production service-in bes `EVE_S3_*` deyeri yeni production bucket-in credentials-ina deyisdirildi; bucket adÄ±, access/secret keys, endpoint, region yoxlamalari kecdi. Bucket adi ve auth key-lÉ™ri staging-dÉ™n ayridir.
- [Davam edir] Production-u yeni bucket config ile deploy et, live service bucket upload/oxu/silme smoke yoxlamasi apar, Railway ve `evetour.az` URL-lerini tesdiq et.
- [Tamamlandi] Production service-in yenilenmis credentials-i ile app-in `bucket_request()` PUT/GET/DELETE smoke testi kecdi; test obyekti silindi.
- [Tamamlandi] Production deploy `23f382c2-35d5-442a-923a-4d87be9b579d` `SUCCESS` oldu.
- [Tamamlandi] `evetour.az` live yoxlamasi: home `200`; admin login `200`; kocurulen `hero_2.jpg`, `hero_3.jpg`, `hero_4.png`, `hero_5.jpg` hamisi `/media.php`-den `200` ve duzgun byte olcusu ile oxundu.
- [Tamamlandi] Son bucket saylari: production 4 obyekt / 4,890,669 byte; staging 5 obyekt / 4,890,669 byte. Staging bucket deyismeyib, production yÃ¼klÉ™mÉ™lÉ™ri ayrica bucket-É™ gedir.
- [Tamamlandi] Migration ve smoke-test ucun yaranan muveqqeti PHP fayllari silindi; qalan iÅŸ: yoxlama nÉ™ticÉ™sini istifadÉ™Ã§iyÉ™ bildirmÉ™k.

## Bucket yukleme tesdiqi

- [Tamamlandi] Production/staging `EVE_S3_*` bes ayarinin her biri eyni oldugu deyerlerle yoxlanildi; dÉ™yÉ™rlÉ™r cap olunmadi.
- [Tamamlandi] Production ve staging Railway-de eyni kod commitini (`5c6384b`) isledir, her iki deploy `SUCCESS`-dir.
- [Tamamlandi] Production bucket-e unikal `reviews/reviews_smoke_<token>.png` test obyektini yukledim, eyni deyerlerle oxuyub hash-ni yoxladim, sonra sildim. Netice: PUT/GET/DELETE PASS. Temp test PHP fayli workspace-den silindi.
- [Tamamlandi] Admin yÃ¼klÉ™mÉ™ marÅŸrutlarÄ±nÄ±n hamÄ±sÄ± bÃ¶lmÉ™ prefiksi vÉ™ DB qeydinin sabit ID-si ilÉ™ obyekt aÃ§arÄ± yaradÄ±r: `reviews/reviews_<id>.<ext>`, `tours/tours_<id>.<ext>`, `hero/hero_<id>.<ext>`. Eyni qeydÉ™ yenidÉ™n ÅŸÉ™kil yÃ¼klÉ™nÉ™ndÉ™ eyni aÃ§ar dÉ™yiÅŸir; bucket-dÉ™ hÉ™min bÃ¶lmÉ™/aÃ§arla faylÄ± bÉ™rpa etmÉ™k mÃ¶vcud qeydin ÅŸÉ™klini qaytarÄ±r.
- [Qeyd] Bucket-dÉ™ki qovluqlar `reviews/`, `tours/`, `hero/` prefikslÉ™ridir; S3 onlarÄ± real qovluq kimi yox, aÃ§ar prefiksi kimi gÃ¶stÉ™rir. Uploads bucket aktivdirsÉ™ bucket-É™ gedir; production-da bÃ¼tÃ¼n tÉ™lÉ™b olunan ayarlar mÃ¶vcuddur.

## Bucket yuklemelerinin prod/staging uygunlugu â€” yeni yoxlama

- [Davam edir] Istifadeci bildirdi ki, production-da da staging-deki kimi bucket prefix/fayl siralanmasi olsun. MÃ¶vcud kod `reviews/reviews_<DB id>.<ext>`, `tours/tours_<DB id>.<ext>` ve `hero/hero_<DB id>.<ext>` formatinda bucket key yaradir; env konfigurasiya ve production deployment-in bu kodu istifade etdiyini ve staging/prod bucket deyerlerinin eyni oldugunu tesdiq etmek lazimdir.

## Yekun merhele

- [Tamamlandi] Kohne `v1`/`v2` taglari GitHub-dan ve lokal tag siyahisindan silindi. Yeni remote taglar: `v1-beforeBucket` (evvelki `main` commit `117c6a5`) ve `v2Bucket` (`main` commit `5c6384b`).
- [Tamamlandi] GitHub `main` ve `staging` source tree hash-lari eynidir: `b24440fc08ced5c0e2c4f2563075d85e9bbac39c`.
- [Tamamlandi] Staging-deki bes `EVE_S3_*` deyiseni de production service-e eyni gizli deyerlerle kocuruldu; deyerler terminale cap edilmedi.
- [Tamamlandi] Production source yeniden deploy edildi. Railway deploy `a9927556-5dca-415d-8b61-d09f76496a78` status `SUCCESS`, running.
- [Tamamlandi] Production yoxlamalari: `https://evetour.az/`, Railway production URL ve `/admin/login.php` hamisi HTTP `200` qaytardi.
- [Qeyd] `^{tree}` yoxlamasinda PowerShell quoting xetasi duzeldildi; son tree hash-lari eyni cixdi. Evvelki runtime loglarinda iki kohne `/uploads/...` sekil yolu 404 gorunmusdu; yeni bucket konfiqurasiyasi upload ve bucket yolunu acir, amma bu kohne local fayllarin bucket-e migrasiyasi bu tapshiriga daxil edilmeyib.
- [Tamamlandi] Lokal checkout `staging` branchina qaytarildi; `novbe.md` lokalda yaradildi ve hele commit edilmemish task jurnali kimi qalir.

## Davam qeydi

- [Tamamlandi] Remote `origin/main` commiti `117c6a5b65ac67601791906a3e88d6b44456e6a9` `v1-beforeBucket` tagi ile qorundu.
- [Tamamlandi] Staging kodu main-e fast-forward-de yuklendi, main commit `5c6384b`; `v2Bucket` tagi bu commite qoyuldu.
- [Xeta / qeyd] Tree hash yoxlamasi PowerShell-in `^{tree}` sintaksisini eristirmesi sebebiyle xetali parametr gonderdi; push-lar ugurlu oldu. Duzgun sintaksisle sonradan yoxlanacaq.
- [Davam edir] Kohne `v1` ve `v2` taglarini sil (yenileri yaradildiqdan sonra), ardinca bucket deyisenlerini staging-dÉ™n production-a kocur.

Remote ref yoxlamasi: `origin/main`=`117c6a5b65ac67601791906a3e88d6b44456e6a9`; `origin/staging`=`17c747617c14e9bde90af38a2d7832f316f6487b`. Movcud remote tag obyektleri: `v1`=`c690cca9563bc463db35568bf891837e42aa4c5d`, `v2`=`d26af59ce76bc08c15443dc070c76f067556cf47`.

- [Davam edir] Baseline-i taglamaq: `v1-beforeBucket` -> origin/main commiti `117c6a5b65ac67601791906a3e88d6b44456e6a9`. Sonra main agacini staging agaci ile eynilesdirib main-e gondermek ve `v2Bucket` yaratmaq.

## Tapshiriq

1. `main`-de olan evvelki versiya taglarini yoxla/sil ve hazirki `main` kodunu `v1-beforeBucket` kimi saxla.
2. `staging` kodunu `main`-e getir ve `v2Bucket` tag-i elave et.
3. Staging-deki bucket qurasdirilishini production-a tetbiq et ve yoxla.

## GediÅŸat

- [Tamamlandi] Repo yoxlanildi: `staging` branch `17c7476` commitindedir; `main` branch `42d1baf` commitindedir. `main` lokalda `origin/main`-den 1 commit qabaqda ve 4 commit geridedir; buna gore remote refler fetch edilenden sonra muqayise olunmalidir.
- [Tamamlandi] Movcud lokal tag adlari: `v1`, `v2`.
- [Xeta / davam edir] Ilk iki lokal shell cagrisi runner-in `helper_unknown_error: setup refresh had errors` xetasi ile basharisiz oldu. Eskalasiya ile repo veziyyeti oxundu. Qaldigim merhele: remote branch/tag reflerini oxumaq; bundan sonra versiya taglari ve branch sinxronizasiyasini etmek.



## Yeni tapsiriq: Tours admin dizayni ve sekil tesviri

- [Tamamlandi] Admin panelindeki Tours sehifesini shadcn/ui, HeroUI ve Design Systems Repo istinadlari ile muasir, responsive idareetme ekranina cevir.
- [Tamamlandi] Her tur ucun sekil ve mecburi description sahesi ile yeni tur yaratma ve movcud turu redakte etme axinini yenile; sekil kartlarina lazimsiz elave informasiya bloku qoyma.
- [Tamamlandi] Axtaris, sekil onizlemesi, mobil duzelisler ve CSRF ile POST silme elave et.
- [Tamamlandi] Deyisiklikleri yalniz staging-e deploy et ve admin login linkini yoxla.

- [Tamamlandi] Railway staging deploy 2e39f5af-73a2-4da6-a900-335727aa2992 Online oldu; homepage/admin login 200, tours sehifesi login-e 302 qaytardi.
- [Tamamlandi] Yoxlama linki: https://evetour-staging.up.railway.app/admin/login.php (Tours bolmesi login-den sonra acilir).


## Tours admin duzelishi: yalniz iki sahe

- [Tamamlandi] Istifade olunmayan qiymet, sira ve sekil tesviri sahelerini Tours formundan ve kartlarindan cixar; yalniz tur adi ve sekil saxla.
- [Tamamlandi] Yeni tur ucun sira avtomatik artsin; edit zamani qiymet, sira ve tesvir kimi kohne DB melumatlari toxunulmadan qalsin.
- [Tamamlandi] Deyisikliyi yalniz Railway staging-e gonder ve login/tours endpointlerini yoxla.

- [Tamamlandi] Staging deployment 9612e392-5579-4a65-88c3-e06508db1468 Online oldu; admin login 200, qorunan Tours sehifesi 302 qaytardi (login telebi).
- [Tamamlandi] Admin yoxlama linki: https://evetour-staging.up.railway.app/admin/login.php.


## Productiona v1 ve admin panelinin yayimi

- [Tamamlandi] Public sayt fayllarini 1 tag-indaki 74448df versiyasinda saxla.
- [Tamamlandi] Staging-deki yalniz dmin/admin.css ve dmin/index.php yeniliklerini v1 bazasina tetbiq et; public redesign fayllarini production commitine daxil etme.
- [Tamamlandi] Production main-e push/deploy et; homepage, admin login, CSS ve admin authentication cavablarini yoxla.

- [Tamamlandi] Production deploy 41f0b416-f9fa-4144-829f-f02b3a4ed5da Online oldu.
- [Tamamlandi] HTTP yoxlamalari: homepage, public CSS, admin CSS ve login 200; dashboard ve Tours admin login telebine gore 302 qaytardi.
- [Tamamlandi] Production admin linki: https://evetour.az/admin/login.php.

## Production SEO yayimi

- [Tamamlandi] SEO metadata, EN/RU canonical ve hreflang, TravelAgency schema, social metadata ve favicon deyiÅŸikliyi production-in v1 kod bazasina ayrica tetbiq edildi; public redesign goturulmedi.
- [Tamamlandi] Production sitemap EN ve RU ana sehife URL-lerini ve dil alternativlerini ehtiva edir.
- [Tamamlandi] Production deploy 7b35ecdf-fbc7-44c4-baa4-b43b1ba8de05 ugurla basladi; home metadata EN/RU, favicon, sitemap ve robots cavablari yoxlanildi.
- [Bloker] Search Console sessiyasi browser alÉ™tinde gorunmur; URL Inspection ve Sitemap submission Google hesabinda icra olunmayib.
- [Qeyd] Ayrica tur URL-leri yoxdur ve prod database tur melumatlarinda test/keyfiyyetsiz metnler var. Yeni index sehifeleri ucun real tur marÅŸrut ve tesvirleri lazimdir.


## Production favicon source ve Search Console

- [Tamamlandi] Verilen C:\Saytlar\EVE\Logo.jpg fayli movcud deyildi; eyni qovluqdaki Logo.png (512x512, seffaf fonlu) yoxlanildi, favicon.png kimi kvadrat ikon hazirlandi ve production HTML linki deyisdirildi.
- [Tamamlandi] Favicon production-a gonderildi; /assets/img/favicon.png 200 image/png qaytardi ve HTML linki yeni fayla baxir.
- [Bloker] Istifadecinin verdiyi Search Console linki web alətinde acilmadi, browser alətinde ise apps/browsers bos qayitdi. Search Console URL Inspection ve sitemap submission bu muhite qosulmus hesab sessiyasi olmadan icra edilmir.


## Google neticesinde faviconun gorunmemesi

- [Tamamlandi] Istifadecinin screenshot-u yoxlanildi: Google-da evvelki title/snippet ve standart globe favicon gorunur; live evetour.az HTML yeni title/description ve favicon.png linkini qaytarir.
- [Tamamlandi] Production endpoint yoxlamasi: /assets/img/favicon.png 200 image/png, /robots.txt 200 text/plain, /sitemap.xml 200 application/xml.
- [Bloker] Google-un cached search result-u Search Console URL Inspection olmadan zorla yenilemek olmur; browser/connected GSC session bu muhite qosulmayib.

## Staging production override ve bilingual News sehifesi

- [Tamamlandi] Production main bazasi esas goturuldu ve staging branch production kodu + News sehifesi ile override edildi.
- [Tamamlandi] Dizayn istinadlari C:\Local Disk D\Dizayn-repolar.txt faylinda tapildi (istifadecinin gosterdiyi Dizayn-repolar qovlugu movcud deyil); travel landing page ve UI system istiqametleri yoxlanildi.
- [Tamamlandi] Public News sehifesi, responsive editorial kart dizayni, EN/RU goruntuleme, ana sehife navigation linkleri ve bilingual metadata elave edildi.
- [Tamamlandi] Admin panelde News CRUD, iki mecburi EN/RU metn sahesi, sekil yukleme/onizleme, CSRF yoxlamasi ve News dashboard linki elave edildi.
- [Tamamlandi] News DB cedveli runtime migration ve schema.sql-a elave edildi; image bucket icazeleri news yolu ucun acildi.
- [Tamamlandi] Sitemap EN/RU ana sehifelerini ve News sehifesini elave etmek ucun yenilendi.
- [Tamamlandi] Railway staging deploy 9db21afe-8678-4e0f-a9a3-0250b4e42f70 SUCCESS oldu; News EN/RU sehifeleri, stylesheet ve sitemap 200 qaytardi, admin/news.php login telebine gore 302 qaytardi.


## News sehifesinin productiona kecidi

- [Tamamlandi] Production main staging-deki production bazali News kodu ile fast-forward edildi; Railway production deploy 3ec28bde-9665-483d-ac34-3251a812121f SUCCESS oldu.
- [Tamamlandi] Live evetour.az News EN/RU title ve H1 dogrulandi; news.css 200, sitemap-de 2 News URL, admin login 200 ve admin/news.php login telebine gore 302 qaytardi.
- [Qeyd] Production DB-de news cedveli ilk public News sorugunda runtime migration ile yaradildi; staging ve production news melumat bazalari ayridir.

## Mobil News naviqasiyasi ve v1

- [Tamamlandi] Production-un News daxil olan versiyasi `v1` Git tag-i kimi yadda saxlanildi; bu tag staging ucun mobil naviqasiya deyisikliyini daxil etmir.
- [Hazirlandi] Ana sehifenin mobil menyusuna a11y atributlu acma duymesi elave edildi; EN/RU acma-baqlama metnleri, Escape ve link secilende baglanma desteklenir.
- [Hazirlandi] Mobil menyu CSS-i ayrica fayla cixarildi; News linki 900px ve daha dar ekranlarda menyu acilanda gorunur.
- [Tamamlandi] Railway staging deploy `7ad44cb8-c0b6-48f1-aada-a963223dec9d` SUCCESS oldu; ana sehife, News sehifesi ve mobil CSS 200 qaytardi, ana sehife HTML-ində mobil menyu duymesi ve News linki gorundu.
- [Qeyd] Mobil naviqasiya deyisikliyi yalniz staging-de saxlanildi; production-a kecirilmeyib.

## Mobil News naviqasiyasinin productiona kecidi

- [Tamamlandi] Staging-de yoxlanmis mobil menu deyisikliyi production `main` branch-e kecirildi; Railway deploy `eaf8af40-652f-49db-bfb4-705a15a1d7ea` SUCCESS oldu.
- [Tamamlandi] Production ana sehife mobil menu duymesini ve News linkini qaytardi; News sehifesi ve mobil CSS 200 cavab verdi.
- [Qeyd] `v1` tag-i production kecidinden evvelki baz versiyada saxlanildi.

## Production SEO yenilenmesi

- [Hazirlandi] Ana sehife EN/RU title ve description metadatalari Baku/Azerbaijan private tour axtaris niyyetine uygunlasdirildi; canonical ve hreflang saxlanildi.
- [Hazirlandi] Ana sehifeye TravelAgency, WebSite ve WebPage JSON-LD qrafi elave edildi; saytin tesdiqli telefon/e-mail deyerleri varsa structured data-ya daxil edilir.
- [Hazirlandi] Ana sehifenin tur fotolari botlar ucun oxuna bilen `img` ve locale title alt metni ile verildi; sekiller lazy load olunur. Rusca review/contact bolme metnleri artiq server terefde render edilir.
- [Hazirlandi] News metadatalari yenilendi ve CollectionPage/BreadcrumbList JSON-LD elave edildi.
- [Hazirlandi] `www.evetour.az` ucun production Railway custom domain yaradildi ve `.htaccess`-de esas domene 301 yonlendirme elave edildi.
- [Bloker] Railway DNS yoxlamasi CNAME teleb edir: `www` -> `4n46ui2p.up.railway.app`; DNS aktivlesmeden www domain ve 301 live yoxlanmayacaq.
- [Tamamlandi] Railway production deploy `46c01048-b2c7-49cc-a9f6-33cb4c7b290d` SUCCESS oldu; EN/RU title, canonical, hreflang, schema, tur `<img>` markup, News schema ve sitemap live yoxlanildi.
- [Tamamlandi] HTTP->HTTPS redirect 301 saxlanildi; sitemap.xml 200 application/xml qaytardi.
- [Bloker] `www.evetour.az` Railway custom domaini yaradildi, amma DNS CNAME yoxlamasi hele `www` -> `4n46ui2p.up.railway.app` teleb edir; DNS set olunandan sonra www->apex 301 live tesdiqlene biler.
- [Qeyd] Google indexlenme ve ranking neticesine zemanet vermir; Search Console-da URL Inspection/sitemap request bu muhite qosulmus hesab sessiyasi olmadan icra edilmir.

## Baku ve Azerbaijan tour keyword sehifeleri

- [Hazirlandi] `/tours.php?lang=en|ru` SEO landing sehifesi ve `/tour.php?id=...&lang=en|ru` her tur ucun ayrica canonical sehifeler elave edildi.
- [Hazirlandi] Ana sehifedeki tur kartlari detail sehifelerine link verir; her sehifede locale metadata, hreflang, breadcrumb ve TouristTrip/ItemList schema var.
- [Hazirlandi] `/sitemap.xml` dinamik sitemap-a rewrite olunur; ana sehife, tours/news sehifeleri ve butun tur detail URL-leri EN/RU hreflang ile siyahiya daxil edilir.
- [Tamamlandi] PHP sintaksisi temizdir; Railway production deploy `7cd3e6cd-9c84-476b-a0cc-ae03bd832412` ve title duzelisinden sonra `d847dcad-7dc8-45c9-b538-1b0b1a9cb00f` SUCCESS oldu.
- [Tamamlandi] Tours EN/RU ve tur detail EN/RU URL-leri 200 qaytardi; sitemap.xml 200 application/xml qaytardi ve 8 turun 16 dil URL-sini daxil etdi.
- [Tamamlandi] Tur detail title-lari uzun DB adlarinda qisa SEO title ile gosterilir; H1 tam tur adini saxlayir.
- [Qeyd] Birinci yer zemanet edilmir. Raqiblerde tur marşrutlari, xidmet detallari ve guclu reyler daha etraflidir; daha yaxsi netice ucun her turun dogru muddet, marşrut, dil, pickup ve qiymete daxil olan melumatlari admin panelde dolu olmalidir.

## `View all tours` ve tours siyahisinin yigisdirmasi

- [Hazirlandi] Ana sehifedeki `View all tours` / `Все туры` duymesi ve artiq tours.php sehifesi goturuldu; tours.php kohne linkler ucun ana sehifenin Tours bolmesine 301 yonlendirir.
- [Hazirlandi] Tur detail sehifelerinin nav, breadcrumb ve footer linkleri ana sehifenin Tours bolmesine kecir; related tour detail linkleri qalir.
- [Hazirlandi] Dynamic sitemap-dan tours.php siyahisi cixarildi, ferdi tur sehifeleri saxlanildi; lazimsiz landing CSS qaydalari temizlendi.
- [Tamamlandi] PHP sintaksisi temizdir; Railway production deploy `da940d52-6ba8-48ee-a078-2067665b18b1` SUCCESS oldu.
- [Tamamlandi] Ana sehife 200 qaytardi, View all tours metni yoxdur, tur detail linkleri qaldi; tours.php 301 ile `/?lang=ru#tours`-a kecir.
- [Tamamlandi] Sitemap 200 application/xml qaytardi; tours.php siyahisi yoxdur, 8 tur detail sehifesinin EN/RU 16 URL-si qalib. Tur detail nav/breadcrumb/footerdan kohne tours.php linkleri temizlendi.

## Sitemap indexlenme auditi ve tur content keyfiyyeti

- [Tapildi] Public tur auditinda 8 turdan 2-sinin adi/təsviri bos, 2-sinin tesviri test metni idi; bir cox RU URL-si EN metne fallback edirdi.
- [Hazirlandi] Bilinen 6 tur ucun EN/RU title ve faydali, unique tesvir fallback-lari elave edildi; RU versiyasi olmayan gelecek tur detail URL-leri noindex olur ve sitemap-e daxil edilmir.
- [Hazirlandi] Adsiz 2 tur ana sehifenin public kartlarindan ve sitemap-den cixarildi; admin panelde tur melumatlari qalir.
- [Tamamlandi] PHP syntax yoxlamalari kecdi; Railway production deploy `523626dd-4bdc-4b46-a422-f6312bd9d8aa` SUCCESS oldu.
- [Tamamlandi] Sitemap.xml 200 application/xml ve 16 URL qaytardi; 6 dolu turun EN/RU 12 URL-si daxildir, bos id=4/5 404-dur ve sitemap-e daxil deyil.
- [Tamamlandi] Public RU tur sehifeleri tercume metnleri qaytarir, noindex deyil; bos RU translation olan gelecek tur URL-leri sitemap-e salinmayacaq.
- [Qeyd] Search Console-un exact Page indexing reason bu muhite qosulmus authenticated browser olmadan oxuna bilmir; live sayt auditinda asagidaki bos/test content problemi tapilib duzeldildi.

## Tur kartlarinin detail linki ve admin redaktesi

- [Tamamlandi] Ana sehife tur kartlarinda diller uzre qisa `Details` / `Подробнее` duymesi var; her link konkret tur ID-si ile `tour.php?id=...&lang=...` formatinda acilir.
- [Tamamlandi] Admin tur formuna EN/RU ad, EN/RU tesvir ve qiymet redaktesi elave edildi; movcud sekil edit davranisi saxlanilir.
- [Tamamlandi] Public tour fallback-lari adminin saxladigi yeni bilingual melumati ezmemesi ucun duzeldildi.
- [Tamamlandi] Railway production deploy `e09ac510-1e5f-42ed-b9ea-a03c3babfe80` SUCCESS oldu; EN kartlarda 8, RU kartlarda hazirda 6 etrafli linki var ve hamisi dogru ID formatindadir. `id=&&lang` linki yoxdur.
- [Tamamlandi] Admin tours anonymous request 302 ile login sehifesine yoneldi; admin login sehifesi 200 qaytardi.
- [Tamamlandi] ID 9 ve 10-da qisa placeholder tesvir `qweqe` tapildi; Guba ve Shahdag ucun EN/RU title ve tesvir fallback-lari production-a elave edildi.
- [Tamamlandi] Railway deploy `63ceac93-c653-400e-a1ac-9687daae741e` SUCCESS oldu; EN/RU ana sehifede 8 detail duymesi var, etiketler ve id href-leri duzgundur, `id=&&lang` yoxdur.
- [Tamamlandi] Sitemap 200 ve 20 URL qaytardi (16 ferdi tour dil URL-si); Guba/Shahdag RU detail sehifeleri tercume olunub ve noindex deyil.

## Qiymet bolmesinin goturulmesi ve detail button

- [Tamamlandi] Qiymet goruntusu homepage tur kartlarindan, tur detail sehifelerinden ve admin tur formundan goturuldu; bazadaki kohne qiymet melumatlari saxlanilir.
- [Tamamlandi] Detail kecidleri kartlarin altinda EN `Details` / RU `Подробнее` button stili ile qaldi; CSS cache versiyasi yenilendi.
- [Tamamlandi] PHP syntax kecdi; Railway production deploy `0913124e-6bad-4d0c-b22b-4760c27dacb6` SUCCESS oldu. Live EN/RU ana sehifelerde 8 button var, qiymet metni yoxdur; detail sehifede Book now CTA qaldi, price bolmesi yoxdur.
- [Tamamlandi] Admin form source-da price input yoxdur; admin login 200, tours sehifesi auth telebine gore 302 qaytardi.

## Kartlardaki etrafli button gorunurluyu

- [Tamamlandi] Choose your experience bolmesindeki her tur kartinin detail linki tam enli, minimum 44px hundurluklu, kontrastli button kimi stillendi; EN Details, RU Подробнее metni ve tur ID linki saxlanildi.
- [Tamamlandi] Ana sehife CSS cache versiyasi 20261229 edildi ki brauzer yeni button stilini gotursun.

## Tour kartlarinda description ve detail kecidinin berpasi

- [Tamamlandi] ssets/css/hero-full-width.css faylindaki .tour-body{display:none} qaydasi goturuldu; kartin basligi, tam description-u ve kecid button-u indi birbasa gorunur.
- [Tamamlandi] Ana sehife kartlarinda EN description/title EN dilinden, RU description/title RU dilinden secilir; description kartin ozunde tam metn kimi gosterilir.
- [Tamamlandi] Her button konkret tur ID-si ile /tour.php?id={ID}&lang={en|ru} sehifesine kecir. CSS cache versiyalari 20261230 edildi.
- [Versiya] Bu duzelisler 3 adi ile Git tag olaraq saxlanilacaq; beyenilmezse 3 versiyasina qayitmaq olar.

## Ana sehifede bir umumi Details button ve sekil kartlari

- [Tamamlandi] Ana sehifenin Choose your experience kartlarindan title/description/detail button goturuldu; kartlarda yalniz tur sekilleri qaldi.
- [Tamamlandi] Kartlar bolmesinin altina bir umumi EN Details / RU Подробнее button elave edildi; /tours.php?lang=en|ru sehifesine aparir.
- [Tamamlandi] 	ours.php EN/RU tur siyahisi, tesvirler ve her turun oz detail sehifesine kliklenen title/sekil ile quruldu.
- [Versiya] Bu duzelisler 4 olaraq saxlanacaq. 3 onceki versiyasina qayitmaq ucun tag kimi qalir.

## Tours sehifesinde kohne sekil-kart dizayni

- [Tamamlandi] 	ours.php tesvirli siyahi dizaynindan homepage-deki 4/2/1 responsive sekil kartlarina qaytarildi.
- [Tamamlandi] Kartlar yalniz sekil kimi gorunur; sekle klik edende hemin turun 	our.php?id={ID}&lang={en|ru} detail sehifesi acilir.
- [Versiya] Bu variant 5 Git tag-i ile saxlanacaq.

## Tours sehifesinde sekil click hereketinin legvi

- [Tamamlandi] Tours sehifesindeki sekil linkleri goturuldu; kart sekillerine klik etmek artiq detail sehifesine kecmir.
- [Tamamlandi] Kart hover/klik affordance-i sonduruldu, sekiller yalniz vizual kart kimi qalir.
- [Versiya] Deyisiklik 6 tag-i ile saxlanacaq.

## Umumi Details button-dan sonra tur melumatlarinin gosterilmesi

- [Tamamlandi] /tours.php?lang=en|ru-da tur adi ve lokal description yeniden gosterilir; layout tesvirli siyahi formasindadir.
- [Tamamlandi] Sekiller kliklenmir; tur detail sehifesine kecid yalniz ad linkinden mumkundur.
- [Versiya] Bu variant 7 tag-i ile saxlanacaq.

## Umumi Details kecidinden birbasa tur detail sehifesine

- [Tamamlandi] Homepage-deki umumi Details duymesi ID 6 turunun detail sehifesine (	our.php?id=6&lang=en|ru) kecir.
- [Tamamlandi] Detail sehifede lokal About us/O nas heading-i description-dan once gosterilir; qalan tur linklerinin hamisi asagidaki Explore other tours bolmesindedir.
- [Versiya] Bu variant 8 tag-i ile saxlanacaq.

## Hreflang ve generative search GEO

- [Tamamlandi] HTML hreflang EN/RU + x-default pair canonical URLs-iga uygun saxlanildi; dynamic XML sitemap-a EN/RU /tours.php alternate pair elave edildi. Tour detaylarinda RU alternate yalniz indekslenebilir RU kontenti varsa verilir.
- [Tamamlandi] RU tours collection-dan RU tercumesi olmayan turlar cixarildi ki hreflang hədəfi qarisiq dilde olmasin.
- [Tamamlandi] TravelAgency schema-sina Baku/Azerbaijan service area, tur expertise knowsAbout; tours collection ve tour detail sehifelerine WebPage/CollectionPage, TouristTrip ve BreadcrumbList elaqeleri elave edildi.
- [Tamamlandi] robots.txt-de OAI Search, Perplexity, Claude Search, Google-Extended ve user-initiated botlara public pages aciq, admin/includes bagli saxlanildi. Root llms.txt elave edildi; preview meta-lari extended snippet ve large image ucun aciqdir.
- [Qeyd] Social profile ve dəqiq ofis koordinatlari public verified source tapilmadigi ucun schema-da uydurulmadi; Search Console-un Search generative AI control-u Google account settings-den ayrica yoxlanmalidir.

## Staging: news yorumlari ve muasir comment dizayni

### Tapshiriq

- [Plan] Datani staging muhitine tam kocur: database qeydləri ve istifade olunan butun media/upload fayllari daxil olmaqla. Kocurmadan evvel staging snapshot/backup gotur; source datani deyisme ve migration-dan sonra say/hash yoxlamalari ile tamligi tesdiq et.
- [Plan] News bolmesinde her xeber sehifesine ziyaretciler ad, yorum metni ve yorum dili (`en` / `ru`) daxil edib gondere bilsin.
- [Plan] Yorum formu ve siyahisi news sehifesinin secilmis diline uygun lokalizedir. Secilmis dildeki yorumlari evvel goster; qalan dillerin yorumlari ardinca, dil etiketi ile gosterilsin.
- [Plan] Her news kartinda/xeber melumatinda yorum sayi gorsensin; say her xeberin oz comment sayina uygun olsun.
- [Plan] Yorumlar xeber ID-sine baglansin, user adi ve dili saxlanilsin. Gosterilen metin HTML kimi icra olunmasin; server terefde input yoxlamasi ve output escaping tetbiq edilsin. DB migration movcud datani ve xeberleri pozmasin.
- [Plan] Mobilde rahat oxunan, responsive comment thread ve aydin form qurulushundan istifade et. Mövcud saytın EN/RU dil seçimi və stilinə uyğunlaşdır.
- [Plan] Deyisiklikleri staging-de yoxla: comment elave etme ve xeberle elaqesi, dil uzre siralama, her xeber ucun say, bos/yanlis input, mobil gorunush, mevcut news sehifeleri. Production-a deploy etme.

### Dizayn istinadlari

- [Pixlpin comment screens](https://pixlpin.com/screens/comments) — comment UI ekran istinadi.
- [Ahmad Shadeed: Rebuilding a comment component with modern CSS](https://ishadeed.com/article/comment-component/) — comment layout ve responsive CSS.
- [8B travel agency template](https://github.com/8bsite/travel-agency-website-template) — travel vizual dili.
- [Tripzo](https://github.com/withaarzoo/Tripzo) — travel sehife layout istinadi.
- [Travel Booking Landing Page](https://github.com/mahmoudmagdyedu/Travel-Booking-Landing-Page) — travel landing vizual istinadi.
- [shadcn/ui](https://ui.shadcn.com/) — accessible form, button ve UI patternleri.
- [Aceternity UI](https://ui.aceternity.com/) — muasir vizual komponent istinadi.
- [HyperUI](https://www.hyperui.dev/) — responsive ve accessible komponent istinadi.

### Staging linkleri

- Public news: [https://evetour-staging.up.railway.app/news.php?lang=en](https://evetour-staging.up.railway.app/news.php?lang=en)
- Public news (RU): [https://evetour-staging.up.railway.app/news.php?lang=ru](https://evetour-staging.up.railway.app/news.php?lang=ru)
- Admin login: [https://evetour-staging.up.railway.app/admin/login.php](https://evetour-staging.up.railway.app/admin/login.php)

### Status

- [Davam edir] Bu bolme yeni tapshirigin scope-unu qeyd edir. Data migration, kod deyisikliyi ve staging deploy tamamlanandan sonra her bendi yoxlama neticesine gore `Tamamlandi` kimi yenile.

### Axinla bagli deqiqleshdirme

- [Plan] Public news siyahisinde her xeber kartinin tamamini kliklenebilir et; xeber ayrica detail sehifede acilsin (`news.php?id={id}&lang={en|ru}`).
- [Plan] Kartda xeber detail sehifesine daxil olmadan once comment iconu/etiketi ile hemin xeberin comment sayini goster.
- [Plan] Detail sehifede xeberin metni ve comment thread/formu olsun; ziyaretci adini, kommentini ve komment dilini secib yaza bilsin.
- [Plan] Sehifenin aktiv dili ile eyni dilli kommentler evvel gosterilsin, diger dil kommentleri dil etiketi ile ardinca gelsin.
- [Plan] Staging yoxlama linkleri: [News siyahisi EN](https://evetour-staging.up.railway.app/news.php?lang=en), [News siyahisi RU](https://evetour-staging.up.railway.app/news.php?lang=ru), [xeber detail sablonu](https://evetour-staging.up.railway.app/news.php?id={id}&lang=en). Detail linkindeki `{id}` real xeber ID-si ile evez olunmalidir.

### Kod icrasi

- [Hazirlandi] News kartlari butovlukde `news.php?id={id}&lang={en|ru}` detail sehifesine kecir; her kartda comment sayi var.
- [Hazirlandi] Xəbər detail səhifəsinə ad, comment mətni və EN/RU dili seçimi olan public form və şərh siyahısı əlavə edildi. Şərhlər xəbər ID-sinə bağlanır, aktiv səhifə dilində olanlar əvvəl sıralanır və output escape olunur.
- [Hazirlandi] `news_comments` cədvəli mövcud saytda təhlükəsiz `CREATE TABLE IF NOT EXISTS` migration-u ilə yaradılır; `schema.sql` də yeniləndi.
- [Hazirlandi] Comment formu, thread, mobil görünüş və klaviatura focus stilləri `assets/css/news.css`-ə əlavə edildi.
- [Bloker] Staging deploy və canlı DB/storage köçürməsi edilməyib: Railway CLI `Unable to get home directory` xətası verdi, `git fetch` isə sandbox-da `.git/FETCH_HEAD` üçün icazə almadı. PHP sintaksis yoxlaması da local `php.exe` üçün `Access is denied` ilə dayandı.
