<?php
require __DIR__.'/includes/functions.php';
$locale=current_locale();

$about=$pdo->query('SELECT * FROM about WHERE id=1')->fetch();

$aboutTitle = $locale === 'ru'
    ? ($about['title_ru'] ?: $about['title_en'] ?: $about['title'])
    : ($about['title_en'] ?: $about['title']);

$aboutBody = $locale === 'ru'
    ? ($about['body_ru'] ?: $about['body_en'] ?: $about['body'])
    : ($about['body_en'] ?: $about['body']);

$aboutButton = $locale === 'ru'
    ? ($about['button_text_ru'] ?: $about['button_text_en'] ?: $about['button_text'])
    : ($about['button_text_en'] ?: $about['button_text']);
$siteName = trim((string)setting('site_name', 'EVE Tour Team'));
if ($siteName === '' || strcasecmp($siteName, 'Your Travel Company') === 0) $siteName = 'EVE Tour Team';
if (trim((string)$aboutTitle) === 'Welcome to EVE tour!') {
    $aboutTitle = $locale === 'ru'
        ? 'Индивидуальные экскурсии по Азербайджану с местными гидами'
        : 'Private Tours in Azerbaijan with Local Guides';
}
$seoTitle = $locale === 'ru'
    ? 'Индивидуальные туры по Баку и Азербайджану | '.$siteName
    : 'Private Tours in Azerbaijan & Baku | '.$siteName;
$seoDescription = $locale === 'ru'
    ? 'Откройте Баку и Азербайджан с местными гидами EVE Tour Team. Выберите индивидуальную экскурсию и спланируйте поездку вместе с нами.'
    : 'Explore Baku and Azerbaijan with local guides. Discover private tours and flexible experiences with EVE Tour Team, then plan your trip with us.';
$canonicalUrl = 'https://evetour.az/'.($locale === 'ru' ? '?lang=ru' : '?lang=en');
$siteEmail = trim((string)setting('email'));
$sitePhone = trim((string)setting('phone'));
$siteLogoUrl = 'https://evetour.az/assets/img/logo-mark.png';
$siteSchema = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'TravelAgency',
            '@id' => 'https://evetour.az/#organization',
            'name' => $siteName,
            'url' => 'https://evetour.az/',
            'logo' => ['@type' => 'ImageObject', 'url' => $siteLogoUrl],
            'image' => $siteLogoUrl,
            'description' => $seoDescription,
            'areaServed' => [
                ['@type' => 'City', 'name' => 'Baku'],
                ['@type' => 'Country', 'name' => 'Azerbaijan'],
            ],
            'knowsAbout' => [
                'Private tours in Baku',
                'Guided tours in Azerbaijan',
                'Absheron and Gobustan tours',
                'Guba and Shahdag tours',
            ],
            'knowsLanguage' => ['en', 'ru'],
            'contactPoint' => array_filter([
                '@type' => 'ContactPoint',
                'contactType' => 'customer service',
                'telephone' => $sitePhone !== '' ? $sitePhone : null,
                'email' => filter_var($siteEmail, FILTER_VALIDATE_EMAIL) ? $siteEmail : null,
                'availableLanguage' => ['English', 'Russian'],
            ]),
        ],
        [
            '@type' => 'WebSite',
            '@id' => 'https://evetour.az/#website',
            'url' => 'https://evetour.az/',
            'name' => $siteName,
            'publisher' => ['@id' => 'https://evetour.az/#organization'],
            'inLanguage' => $locale,
        ],
        [
            '@type' => 'WebPage',
            '@id' => $canonicalUrl.'#webpage',
            'url' => $canonicalUrl,
            'name' => $seoTitle,
            'description' => $seoDescription,
            'isPartOf' => ['@id' => 'https://evetour.az/#website'],
            'about' => ['@id' => 'https://evetour.az/#organization'],
            'inLanguage' => $locale,
        ],
    ],
];
$heroEyebrow = setting('hero_eyebrow', 'PRIVATE TRAVEL - LOCAL EXPERIENCES');
if ($locale === 'ru') {
    if (empty($about['title_ru']) && trim($aboutTitle) === 'Welcome to EVE tour!') $aboutTitle = tr('hero_title_default');
    if (empty($about['body_ru']) && trim($aboutBody) === 'Create memorable private tours and experiences with a local travel team.') $aboutBody = tr('hero_body_default');
    if (empty($about['button_text_ru']) && in_array(trim($aboutButton), ['Discover more', 'Explore tours'], true)) $aboutButton = tr('hero_button_default');
    if (stripos(trim($heroEyebrow), 'PRIVATE TRAVEL') === 0) $heroEyebrow = tr('hero_eyebrow_default');
    elseif (trim($heroEyebrow) === 'Explore Azerbaijan') $heroEyebrow = tr('hero_azerbaijan');
}
$heroPositionX=max(0,min(100,(int)setting('hero_position_x','50'))); $heroPositionY=max(0,min(100,(int)setting('hero_position_y','50')));
$heroSlides=[];
foreach($pdo->query('SELECT id,image FROM hero_images ORDER BY sort_order,id')->fetchAll() as $heroImage){$existingImage=site_image($heroImage['image'],'');if($existingImage)$heroSlides[]=['image'=>$existingImage,'x'=>max(0,min(100,(int)setting('hero_image_'.$heroImage['id'].'_position_x','50'))),'y'=>max(0,min(100,(int)setting('hero_image_'.$heroImage['id'].'_position_y','50')))];}
if($about['image'] && site_image($about['image'],'')) $heroSlides[]=['image'=>site_image($about['image'],''),'x'=>$heroPositionX,'y'=>$heroPositionY];
if(!$heroSlides) $heroSlides[]=['image'=>'assets/img/placeholder.svg','x'=>50,'y'=>50];

$tours=$pdo->query('SELECT * FROM tours ORDER BY sort_order,id LIMIT 8')->fetchAll();

foreach($tours as &$tour){
    $tour['image']=site_image($tour['image'] ?? '');
    $tour=array_merge($tour,public_tour_content($tour));
}
unset($tour);
$tours=array_values(array_filter($tours,static fn($tour)=>!empty($tour['title_en'])&&($locale!=='ru'||!empty($tour['index_ru']))));

$reviews=$pdo->query('SELECT * FROM reviews ORDER BY sort_order,id')->fetchAll();
foreach($reviews as &$review) $review['image']=site_image($review['image'] ?? '','assets/img/avatar.svg');
unset($review);

?>
<!doctype html><html lang="<?=e($locale)?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($seoTitle)?></title><meta name="description" content="<?=e($seoDescription)?>"><meta name="robots" content="index,follow,max-snippet:-1,max-image-preview:large,max-video-preview:-1"><link rel="canonical" href="<?=e($canonicalUrl)?>"><link rel="alternate" hreflang="en" href="https://evetour.az/?lang=en"><link rel="alternate" hreflang="ru" href="https://evetour.az/?lang=ru"><link rel="alternate" hreflang="x-default" href="https://evetour.az/?lang=en"><meta property="og:site_name" content="<?=e($siteName)?>"><meta property="og:type" content="website"><meta property="og:locale" content="<?=$locale==='ru'?'ru_RU':'en_US'?>"><meta property="og:title" content="<?=e($seoTitle)?>"><meta property="og:description" content="<?=e($seoDescription)?>"><meta property="og:url" content="<?=e($canonicalUrl)?>"><meta property="og:image" content="https://evetour.az/assets/img/logo-mark.png"><meta property="og:image:alt" content="<?=e($siteName)?> logo"><meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="<?=e($seoTitle)?>"><meta name="twitter:description" content="<?=e($seoDescription)?>"><meta name="twitter:image" content="https://evetour.az/assets/img/logo-mark.png"><link rel="icon" type="image/png" sizes="512x512" href="/assets/img/favicon.png"><link rel="apple-touch-icon" href="/assets/img/favicon.png"><script type="application/ld+json"><?=json_encode($siteSchema,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?></script><?php if(!empty($heroSlides[0]['image'])):?><link rel="preload" as="image" href="<?=e($heroSlides[0]['image'])?>" fetchpriority="high"><?php endif;?><link rel="stylesheet" href="assets/css/style.css?v=20261231"><link rel="stylesheet" href="assets/css/hero-full-width.css?v=20261231"><link rel="stylesheet" href="assets/css/reviews-slider.css?v=20261008"><link rel="stylesheet" href="assets/css/mobile-nav.css?v=20261226"></head><body>
<header><div class="nav"><a class="logo" href="#about" aria-label="EVE TOUR TEAM"><img class="site-logo" src="assets/img/logo-mark.png" alt=""><span class="brand-lockup"><strong>EVE <em>TOUR</em></strong><small>TEAM</small></span></a><nav id="primary-navigation" aria-label="Primary navigation"><a href="#about"><?=e(tr('about'))?></a><a href="#tours"><?=e(tr('tours'))?></a><a href="#reviews"><?=e(tr('reviews'))?></a><a href="news.php?lang=<?=e($locale)?>"><?=e(tr('news'))?></a><a href="#contact"><?=e(tr('contact'))?></a></nav><div class="nav-actions"><div class="language-switcher"><?php foreach(supported_locales() as $code=>$label):?><a class="<?=$locale===$code?'active':''?>" href="?lang=<?=e($code)?>"><?=e($label)?></a><?php endforeach;?></div><a class="navbtn" href="#contact"><?=e(tr('book_now'))?></a><button class="nav-toggle" type="button" aria-label="<?=e(tr('open_menu'))?>" aria-controls="primary-navigation" aria-expanded="false"><span aria-hidden="true">☰</span></button></div></div></header><main>

    <section id="about" class="hero"><div class="hero-image" id="hero-image" style="background-image:url('<?=e($heroSlides[0]['image'])?>');background-position:<?=$heroSlides[0]['x']?>% <?=$heroSlides[0]['y']?>%"></div><div class="hero-overlay"></div><div class="hero-content"><span class="eyebrow"><?=e(setting('hero_eyebrow','PRIVATE TRAVEL • LOCAL EXPERIENCES'))?></span>
    <h1><?=e($aboutTitle)?></h1>
<p><?=nl2br(e($aboutBody))?></p>
<a class="btn" href="<?=e($about['button_url'])?>"><?=e($aboutButton)?> →</a>
</div></section>
<section id="tours" class="section"><div class="section-title"><span><?=e(tr('tour_label'))?></span><h2><?=e(tr('choose_experience'))?></h2></div><div class="tour-grid"><?php foreach($tours as $index=>$t): $cardTitle=$locale==='ru'?($t['title_ru']?:$t['title_en']):($t['title_en']?:$t['title_ru']); ?><article class="tour<?=$index===0 ? ' first-tour' : ''?>"><div class="tour-img"><img src="<?=e($t['image'] ?: 'assets/img/placeholder.svg')?>" alt="<?=e($cardTitle)?>" loading="lazy" decoding="async"></div></article><?php endforeach;?></div><div class="tour-section-action"><a class="tour-open" href="/tour.php?id=6&amp;lang=<?=e($locale)?>"><?=e(tr('view_tour'))?> →</a></div></section>
<section id="reviews" class="section reviews"><div class="section-title"><span><?=e(tr('review_label'))?></span><h2><?=e(tr('what_guests_say'))?></h2></div><div class="reviews-slider"><button class="review-arrow review-arrow-prev" type="button" aria-label="<?=e(tr('previous_review'))?>">←</button><div class="review-viewport"><div class="review-track"><?php foreach($reviews as $index=>$r): ?><article class="review"><img src="<?=e($r['image'] ?: 'assets/img/avatar.svg')?>" alt="<?=e(trim((string)$r['name']).($r['location'] ? ' — '.$r['location'] : ''))?>" loading="<?=$index===0?'eager':'lazy'?>" decoding="async"></article><?php endforeach;?></div></div><button class="review-arrow review-arrow-next" type="button" aria-label="<?=e(tr('next_review'))?>">→</button></div></section>
<section id="contact" class="contact"><div><span class="eyebrow"><?=e(tr('contact_label'))?></span><h2><?=e(tr('plan_trip'))?></h2><p><?=e(tr('contact_intro'))?></p></div><form method="post" action="contact.php" target="_blank"><input type="hidden" name="lang" value="<?=e($locale)?>"><input type="hidden" name="device" value=""><input name="name" placeholder="<?=e(tr('your_name'))?>" required><textarea name="message" rows="5" placeholder="<?=e(tr('your_message'))?>" required></textarea><button class="btn"><?=e(tr('send_request'))?></button></form></section></main><footer><div><?=e($siteName)?></div><div><a href="news.php?lang=<?=e($locale)?>"><?=e(tr('news'))?></a></div><div><?=e($siteEmail)?> · <?=e($sitePhone)?></div></footer>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const ui = <?=json_encode(['tour_label'=>tr('tour_label'),'choose_experience'=>tr('choose_experience'),'review_label'=>tr('review_label'),'what_guests_say'=>tr('what_guests_say'),'contact_label'=>tr('contact_label'),'plan_trip'=>tr('plan_trip'),'contact_intro'=>tr('contact_intro'),'your_name'=>tr('your_name'),'your_message'=>tr('your_message'),'send_request'=>tr('send_request')],JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT)?>;
    const text = (selector, value) => { const node=document.querySelector(selector); if(node) node.textContent=value; };
    text('#tours .section-title span',ui.tour_label); text('#tours .section-title h2',ui.choose_experience);
    text('#reviews .section-title span',ui.review_label); text('#reviews .section-title h2',ui.what_guests_say);
    text('#contact .eyebrow',ui.contact_label); text('#contact h2',ui.plan_trip); text('#contact p',ui.contact_intro);
    const contactForm=document.querySelector('#contact form');
    if(contactForm){
        const nameField=contactForm.querySelector('[name="name"]'), messageField=contactForm.querySelector('[name="message"]');
        nameField.placeholder=ui.your_name; messageField.placeholder=ui.your_message; contactForm.querySelector('button').firstChild.nodeValue=ui.send_request+' ';
        const isMobileDevice=/Android|iPhone|iPad|iPod/i.test(navigator.userAgent)||(navigator.platform==='MacIntel'&&navigator.maxTouchPoints>1);
        contactForm.target=isMobileDevice?'_self':'_blank';
        contactForm.querySelector('[name="device"]').value=isMobileDevice?'mobile':'desktop';
    }

    /* =========================
       TOUR CARDS
       ========================= */

    const tours = [...document.querySelectorAll('.tour')];

    document.addEventListener('click', function (event) {

        if (tours.some(tour => tour.classList.contains('is-expanded'))) {

            tours.forEach(tour => {
                tour.classList.remove('is-expanded');
            });

            event.stopImmediatePropagation();
        }

    }, true);

    tours.forEach(function (tour) {

        tour.addEventListener('click', function () {

            tours.forEach(function (card) {
                card.classList.remove('is-expanded');
            });

            tour.classList.add('is-expanded');

        });

    });

    document.addEventListener('keydown', function (event) {

        if (event.key === 'Escape') {

            tours.forEach(function (tour) {
                tour.classList.remove('is-expanded');
            });

        }

    });


    /* =========================
       REVIEWS INFINITE CAROUSEL
       ========================= */

    const viewport = document.querySelector('.review-viewport');
    const track = document.querySelector('.review-track');
    const previous = document.querySelector('.review-arrow-prev');
    const next = document.querySelector('.review-arrow-next');

    if (!viewport || !track) {
        return;
    }

    /* Original şəkilləri götürürük */

    const originalCards = [...track.querySelectorAll('.review')];

    if (originalCards.length <= 1) {
        return;
    }


    /* Şəkillərin kopyalarını yaradırıq.
       Beləliklə sonsuz karusel effekti alınır. */

    originalCards.forEach(function (card) {

        const clone = card.cloneNode(true);

        clone.setAttribute('aria-hidden', 'true');

        track.appendChild(clone);

    });


    /* =========================
       AUTO MOVEMENT
       ========================= */

    let position = 0;

    let isDragging = false;

    let startX = 0;
    let startPosition = 0;

    let animationFrame;
    let lastFrameTime = null;

    // CSS pixels per second keep the motion consistent across display refresh rates.
    const speed = 42;


    function getCardWidth() {

        const card = track.querySelector('.review');

        if (!card) {
            return 0;
        }

        const gap =
            parseFloat(getComputedStyle(track).gap) || 0;

        return card.getBoundingClientRect().width + gap;

    }


    function getLoopWidth() {

        return getCardWidth() * originalCards.length;

    }


    function normalizePosition() {

        const loopWidth = getLoopWidth();

        if (loopWidth > 0) {
            position = ((position % loopWidth) + loopWidth) % loopWidth;
        }

    }


    function render() {

        const deviceScale = window.devicePixelRatio || 1;
        const crispPosition = Math.round(position * deviceScale) / deviceScale;
        track.style.transform = `translateX(${-crispPosition}px)`;

    }


    function animate(timestamp) {

        const elapsed = lastFrameTime === null
            ? 0
            : Math.min((timestamp - lastFrameTime) / 1000, 0.05);
        lastFrameTime = timestamp;

        if (!isDragging) {

            position += speed * elapsed;
            normalizePosition();
            render();

        }

        animationFrame = requestAnimationFrame(animate);

    }


    /* Başlat */

    requestAnimationFrame(animate);


    /* =========================
       MOUSE DRAG
       ========================= */

    viewport.addEventListener('mousedown', function (event) {

        isDragging = true;

        startX = event.clientX;

        startPosition = position;

        viewport.classList.add('is-dragging');

    });


    document.addEventListener('mousemove', function (event) {

        if (!isDragging) {
            return;
        }

        const distance =
            startX - event.clientX;

        position = startPosition + distance;

        const loopWidth = getLoopWidth();

        while (position < 0) {
            position += loopWidth;
        }

        while (position >= loopWidth) {
            position -= loopWidth;
        }

        render();

    });


    document.addEventListener('mouseup', function () {

        if (!isDragging) {
            return;
        }

        isDragging = false;

        viewport.classList.remove('is-dragging');

    });


    /* =========================
       TOUCH / MOBILE
       ========================= */

    viewport.addEventListener(
        'touchstart',
        function (event) {

            isDragging = true;

            startX =
                event.touches[0].clientX;

            startPosition = position;

        },
        { passive: true }
    );


    viewport.addEventListener(
        'touchmove',
        function (event) {

            if (!isDragging) {
                return;
            }

            const distance =
                startX -
                event.touches[0].clientX;

            position =
                startPosition + distance;

            const loopWidth = getLoopWidth();

            while (position < 0) {
                position += loopWidth;
            }

            while (position >= loopWidth) {
                position -= loopWidth;
            }

            render();

        },
        { passive: true }
    );


    viewport.addEventListener(
        'touchend',
        function () {

            isDragging = false;

        }
    );


    /* =========================
       ARROWS
       ========================= */

    if (previous) {

        previous.addEventListener(
            'click',
            function () {

                position -= getCardWidth();

                const loopWidth = getLoopWidth();

                while (position < 0) {
                    position += loopWidth;
                }

                render();

            }
        );

    }


    if (next) {

        next.addEventListener(
            'click',
            function () {

                position += getCardWidth();

                const loopWidth = getLoopWidth();

                if (position >= loopWidth) {
                    position -= loopWidth;
                }

                render();

            }
        );

    }


    /* =========================
       RESIZE
       ========================= */

    window.addEventListener('resize', function () {

        const loopWidth = getLoopWidth();

        if (loopWidth > 0 && position >= loopWidth) {
            position %= loopWidth;
        }

        render();

    });

});
</script>


<?php if(count($heroSlides)>1):?>
<script>
const heroSlides=<?=json_encode(array_values($heroSlides),JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT)?>;
const heroImage=document.getElementById('hero-image');
let heroImageIndex=0;

function preloadHeroImage(url){
 return new Promise((resolve,reject)=>{
  const image=new Image();
  image.onload=()=>{
   if(typeof image.decode==='function') image.decode().then(resolve,reject);
   else resolve();
  };
  image.onerror=reject;
  image.src=url;
  if(image.complete&&image.naturalWidth>0){
   if(typeof image.decode==='function') image.decode().then(resolve,reject);
   else resolve();
  }
 });
}

async function showNextHero(){
 const nextIndex=(heroImageIndex+1)%heroSlides.length;
 const slide=heroSlides[nextIndex];
 try{
  await preloadHeroImage(slide.image);
  heroImage.style.backgroundPosition=`${slide.x}% ${slide.y}%`;
  heroImage.style.backgroundImage=`url("${slide.image}")`;
  heroImageIndex=nextIndex;
 }catch(_){
  // Keep the current image visible if the next slide cannot be loaded.
 }
 window.setTimeout(showNextHero,3000);
}

window.setTimeout(showNextHero,3000);
</script>
<?php endif;?>
<script>
document.addEventListener('DOMContentLoaded',()=>{
 const toggle=document.querySelector('.nav-toggle');
 const menu=document.getElementById('primary-navigation');
 if(!toggle||!menu)return;
 const openLabel=<?=json_encode(tr('open_menu'))?>;
 const closeLabel=<?=json_encode(tr('close_menu'))?>;
 const close=()=>{menu.classList.remove('is-open');toggle.setAttribute('aria-expanded','false');toggle.setAttribute('aria-label',openLabel)};
 toggle.addEventListener('click',()=>{const open=toggle.getAttribute('aria-expanded')!=='true';menu.classList.toggle('is-open',open);toggle.setAttribute('aria-expanded',String(open));toggle.setAttribute('aria-label',open?closeLabel:openLabel)});
 menu.querySelectorAll('a').forEach(link=>link.addEventListener('click',close));
 document.addEventListener('keydown',event=>{if(event.key==='Escape')close()});
 window.addEventListener('resize',()=>{if(window.innerWidth>900)close()});
});
</script>
</body></html>
