<?php

namespace Database\Seeders\SeoContent\Guides;

/**
 * Draft of the guide "How long does cargo take to Uzbekistan" (SEO/GEO plan), in Russian, English and Uzbek.
 * The transit times are the ones of the direction pages, so the site gives one answer everywhere.
 */
class TransitTimes
{
    /**
     * @return array<string, mixed>
     */
    public static function post(): array
    {
        return [
            'slug' => 'cargo-transit-times-to-uzbekistan',
            'image' => 'news-trade-routes.jpg',
            'title' => [
                'en' => 'How long does cargo take to Uzbekistan: transit times from China, Turkey, Russia, Europe and Korea',
                'ru' => 'Сколько идёт груз в Узбекистан: сроки доставки из Китая, Турции, России, Европы и Кореи',
                'uz' => 'Yuk Oʻzbekistonga qancha vaqtda yetadi: Xitoy, Turkiya, Rossiya, Yevropa va Koreyadan yetkazish muddatlari',
            ],
            'excerpt' => [
                'en' => 'Typical transit times to Tashkent for every direction and mode of transport — and five ways not to lose time.',
                'ru' => 'Ориентировочные сроки доставки в Ташкент по каждому направлению и виду транспорта — и пять способов не потерять время.',
                'uz' => 'Har bir yoʻnalish va transport turi boʻyicha Toshkentgacha taxminiy muddatlar — va vaqtni yoʻqotmaslikning besh usuli.',
            ],
            'seo_title' => [
                'en' => 'Cargo Transit Times to Uzbekistan by Country — EGS Group',
                'ru' => 'Сроки доставки грузов в Узбекистан по странам — EGS Group',
                'uz' => 'Oʻzbekistonga yuk yetkazish muddatlari — EGS Group',
            ],
            'seo_description' => [
                'en' => 'How long cargo takes to Tashkent from China, Turkey, Russia, Europe and Korea by truck, rail, sea and air: typical transit times and what affects them.',
                'ru' => 'Сколько идёт груз в Ташкент из Китая, Турции, России, Европы и Кореи фурой, по ж/д, морем и самолётом: ориентировочные сроки и что на них влияет.',
                'uz' => 'Xitoy, Turkiya, Rossiya, Yevropa va Koreyadan Toshkentga yuk fura, temir yoʻl, dengiz va havoda qancha yuradi: taxminiy muddatlar va ularga nima taʼsir qiladi.',
            ],
            'content' => [
                'ru' => '<p>Срок доставки в Узбекистан зависит от трёх вещей: страны отправления, вида транспорта и готовности документов. Ниже — ориентировочные сроки, которые мы видим на практике по основным направлениям. Это время от склада поставщика до Ташкента без учёта задержек на границах; точный срок для вашего груза менеджер назовёт вместе с расчётом.</p>'
                    .'<h2>Из Китая</h2>'
                    .'<ul><li>Фура (FTL) через Иркештам или Хоргос — обычно 10–15 дней.</li><li>Сборный груз (LTL) с консолидацией в Иу, Гуанчжоу или Шанхае — ориентировочно 15–25 дней с учётом сборки партии.</li><li>Ж/д контейнер через Алашанькоу или Хоргос — обычно 15–25 дней.</li><li>Самолёт — обычно 3–5 дней с учётом оформления.</li></ul>'
                    .'<p>Маршруты, погранпереходы и документы — на странице <a href="/directions/china">грузоперевозок из Китая</a>.</p>'
                    .'<h2>Из Турции</h2>'
                    .'<ul><li>Фура из Стамбула, Бурсы или Измира — обычно 8–14 дней.</li><li>Сборный груз из Стамбула — ориентировочно 12–20 дней.</li><li>Самолёт Стамбул — Ташкент — обычно 2–4 дня.</li></ul>'
                    .'<p>Крупные и тяжёлые партии можно отправить мультимодально: по железной дороге через Грузию и Азербайджан и паромом через Каспий. Подробнее — <a href="/directions/turkey">грузоперевозки из Турции</a>.</p>'
                    .'<h2>Из России</h2>'
                    .'<ul><li>Фура Москва — Ташкент — обычно 6–10 дней.</li><li>Сборный груз — обычно 8–14 дней с учётом консолидации.</li><li>Ж/д вагон или контейнер — обычно 10–16 дней.</li><li>Самолёт Москва — Ташкент — обычно 1–3 дня.</li></ul>'
                    .'<p>Груз идёт транзитом через Казахстан. Подробнее — <a href="/directions/russia">грузоперевозки из России</a>.</p>'
                    .'<h2>Из Европы</h2>'
                    .'<ul><li>Фура из Германии или Польши — обычно 12–20 дней.</li><li>Средний коридор через Турцию, Грузию и Каспий — ориентировочно 20–35 дней.</li><li>Морской контейнер до Грузии или Турции и дальше по суше — ориентировочно 30–45 дней.</li><li>Самолёт — обычно 2–5 дней.</li></ul>'
                    .'<p>Подробнее — <a href="/directions/europe">грузоперевозки из Европы</a>.</p>'
                    .'<h2>Из Южной Кореи</h2>'
                    .'<ul><li>Море до Китая или Владивостока и дальше по железной дороге — ориентировочно 30–45 дней.</li><li>Самолёт из Инчхона — обычно 2–5 дней.</li><li>Курьерская доставка документов и образцов — обычно 3–7 дней.</li></ul>'
                    .'<p>Подробнее — <a href="/directions/south-korea">доставка грузов из Кореи</a>.</p>'
                    .'<h2>По Центральной Азии</h2>'
                    .'<ul><li>Фура Алматы — Ташкент — обычно 1–3 дня.</li><li>Сборный груз по региону — обычно 2–6 дней в зависимости от маршрута.</li></ul>'
                    .'<p>Подробнее — <a href="/directions/kazakhstan-central-asia">грузоперевозки по Центральной Азии</a>.</p>'
                    .'<h2>Что влияет на срок</h2>'
                    .'<ul><li><strong>Вид транспорта.</strong> Самолёт быстрее всего, но дороже; железная дорога и море выгоднее для крупных партий, но дольше. Сравнение видов транспорта — в разделе <a href="/solutions">услуг</a>.</li><li><strong>Сборка партии.</strong> <a href="/solutions/groupage-cargo">Сборный груз</a> ждёт, пока соберётся машина или контейнер, — это добавляет несколько дней.</li><li><strong>Границы.</strong> Очереди на погранпереходах меняются по сезонам и перед праздниками.</li><li><strong>Документы.</strong> Ошибка в инвойсе или нехватка сертификата задерживает груз на таможне чаще, чем дорога.</li><li><strong>Тип груза.</strong> <a href="/solutions/dangerous-goods">Опасные</a>, <a href="/solutions/oversized-cargo">негабаритные</a> и <a href="/solutions/temperature-controlled-cargo">температурные</a> грузы требуют согласований и специального транспорта.</li></ul>'
                    .'<h2>Как не потерять время</h2>'
                    .'<ol><li>Проверьте документы до отправки: инвойс, упаковочный лист и данные получателя должны совпадать.</li><li>Заранее узнайте код ТН ВЭД и нужны ли сертификаты — это можно сделать ещё до оплаты товара. Поможет <a href="/solutions/customs-clearance">таможенное оформление</a> EGS Group.</li><li>Давайте экспедитору окно доставки, а не одну дату: так проще выбрать рейс и избежать простоя.</li><li>Срочную часть партии отправьте самолётом, а основной объём — фурой или по железной дороге.</li><li>В высокий сезон и перед праздниками бронируйте транспорт заранее.</li></ol>'
                    .'<p>Сроки в статье ориентировочные. Точный срок и цену для вашего груза менеджер EGS Group назовёт в течение 2 рабочих часов — оставьте <a href="/request-a-quote">заявку на расчёт</a>.</p>',
                'en' => '<p>The transit time to Uzbekistan depends on three things: the country of departure, the mode of transport and how ready the documents are. Below are the typical transit times we see in practice on the main directions. They run from the supplier’s warehouse to Tashkent, without delays at the borders; your manager gives the exact time for your cargo together with the quote.</p>'
                    .'<h2>From China</h2>'
                    .'<ul><li>Full truck (FTL) via Irkeshtam or Khorgos — usually 10–15 days.</li><li>Groupage (LTL) consolidated in Yiwu, Guangzhou or Shanghai — about 15–25 days, including the time to fill the truck.</li><li>Rail container via Alashankou or Khorgos — usually 15–25 days.</li><li>Air — usually 3–5 days, including clearance.</li></ul>'
                    .'<p>Routes, border crossings and documents are on the page about <a href="/en/directions/china">freight from China</a>.</p>'
                    .'<h2>From Turkey</h2>'
                    .'<ul><li>Truck from Istanbul, Bursa or Izmir — usually 8–14 days.</li><li>Groupage from Istanbul — about 12–20 days.</li><li>Air Istanbul — Tashkent — usually 2–4 days.</li></ul>'
                    .'<p>Large and heavy consignments can go multimodal: by rail through Georgia and Azerbaijan and by ferry across the Caspian Sea. More on <a href="/en/directions/turkey">freight from Turkey</a>.</p>'
                    .'<h2>From Russia</h2>'
                    .'<ul><li>Truck Moscow — Tashkent — usually 6–10 days.</li><li>Groupage — usually 8–14 days, including consolidation.</li><li>Rail wagon or container — usually 10–16 days.</li><li>Air Moscow — Tashkent — usually 1–3 days.</li></ul>'
                    .'<p>The cargo transits Kazakhstan. More on <a href="/en/directions/russia">freight from Russia</a>.</p>'
                    .'<h2>From Europe</h2>'
                    .'<ul><li>Truck from Germany or Poland — usually 12–20 days.</li><li>Middle Corridor through Turkey, Georgia and the Caspian Sea — about 20–35 days.</li><li>Sea container to Georgia or Turkey and on by land — about 30–45 days.</li><li>Air — usually 2–5 days.</li></ul>'
                    .'<p>More on <a href="/en/directions/europe">freight from Europe</a>.</p>'
                    .'<h2>From South Korea</h2>'
                    .'<ul><li>Sea to China or Vladivostok and on by rail — about 30–45 days.</li><li>Air from Incheon — usually 2–5 days.</li><li>Courier delivery of documents and samples — usually 3–7 days.</li></ul>'
                    .'<p>More on <a href="/en/directions/south-korea">shipping from Korea</a>.</p>'
                    .'<h2>Within Central Asia</h2>'
                    .'<ul><li>Truck Almaty — Tashkent — usually 1–3 days.</li><li>Groupage within the region — usually 2–6 days, depending on the route.</li></ul>'
                    .'<p>More on <a href="/en/directions/kazakhstan-central-asia">freight across Central Asia</a>.</p>'
                    .'<h2>What affects the transit time</h2>'
                    .'<ul><li><strong>Mode of transport.</strong> Air is the fastest but costs more; rail and sea pay off for large consignments but take longer. Compare the modes in our <a href="/en/solutions">solutions</a>.</li><li><strong>Consolidation.</strong> <a href="/en/solutions/groupage-cargo">Groupage cargo</a> waits until the truck or container is full, which adds a few days.</li><li><strong>Borders.</strong> Queues at the border crossings change with the seasons and before holidays.</li><li><strong>Documents.</strong> A mistake in the invoice or a missing certificate holds cargo at customs more often than the road does.</li><li><strong>Type of cargo.</strong> <a href="/en/solutions/dangerous-goods">Dangerous</a>, <a href="/en/solutions/oversized-cargo">oversized</a> and <a href="/en/solutions/temperature-controlled-cargo">temperature-controlled</a> cargo needs approvals and special vehicles.</li></ul>'
                    .'<h2>How not to lose time</h2>'
                    .'<ol><li>Check the documents before shipping: the invoice, the packing list and the consignee details must match.</li><li>Find out the HS code and whether certificates are needed in advance — even before you pay for the goods. EGS Group <a href="/en/solutions/customs-clearance">customs clearance</a> can help.</li><li>Give your forwarder a delivery window rather than a single date: it makes it easier to pick a departure and avoid idle time.</li><li>Send the urgent part of a consignment by air and the bulk by truck or rail.</li><li>In the high season and before holidays, book transport early.</li></ol>'
                    .'<p>The transit times in this article are typical, not guaranteed. An EGS Group manager gives the exact time and price for your cargo within 2 working hours — <a href="/en/request-a-quote">request a quote</a>.</p>',
                'uz' => '<p>Oʻzbekistonga yetkazish muddati uch narsaga bogʻliq: joʻnatish mamlakati, transport turi va hujjatlarning tayyorligi. Quyida asosiy yoʻnalishlar boʻyicha amalda koʻradigan taxminiy muddatlarimiz keltirilgan. Bu yetkazib beruvchining omboridan Toshkentgacha boʻlgan vaqt, chegaralardagi kechikishlarsiz; yukingiz uchun aniq muddatni menejer hisob-kitob bilan birga aytadi.</p>'
                    .'<h2>Xitoydan</h2>'
                    .'<ul><li>Irkeshtom yoki Xorgos orqali fura (FTL) — odatda 10–15 kun.</li><li>Yiwu, Guanchjou yoki Shanxayda konsolidatsiya qilingan yigʻma yuk (LTL) — partiya yigʻilishini hisobga olib taxminan 15–25 kun.</li><li>Alashankou yoki Xorgos orqali temir yoʻl konteyneri — odatda 15–25 kun.</li><li>Samolyot — rasmiylashtiruv bilan odatda 3–5 kun.</li></ul>'
                    .'<p>Yoʻnalishlar, chegara oʻtish joylari va hujjatlar — <a href="/uz/directions/china">Xitoydan yuk tashish</a> sahifasida.</p>'
                    .'<h2>Turkiyadan</h2>'
                    .'<ul><li>Istanbul, Bursa yoki Izmirdan fura — odatda 8–14 kun.</li><li>Istanbuldan yigʻma yuk — taxminan 12–20 kun.</li><li>Istanbul — Toshkent samolyoti — odatda 2–4 kun.</li></ul>'
                    .'<p>Yirik va ogʻir partiyalarni multimodal joʻnatish mumkin: Gruziya va Ozarbayjon orqali temir yoʻlda va Kaspiy orqali paromda. Batafsil — <a href="/uz/directions/turkey">Turkiyadan yuk tashish</a>.</p>'
                    .'<h2>Rossiyadan</h2>'
                    .'<ul><li>Moskva — Toshkent furasi — odatda 6–10 kun.</li><li>Yigʻma yuk — konsolidatsiya bilan odatda 8–14 kun.</li><li>Temir yoʻl vagoni yoki konteyneri — odatda 10–16 kun.</li><li>Moskva — Toshkent samolyoti — odatda 1–3 kun.</li></ul>'
                    .'<p>Yuk Qozogʻiston orqali tranzitda keladi. Batafsil — <a href="/uz/directions/russia">Rossiyadan yuk tashish</a>.</p>'
                    .'<h2>Yevropadan</h2>'
                    .'<ul><li>Germaniya yoki Polshadan fura — odatda 12–20 kun.</li><li>Turkiya, Gruziya va Kaspiy orqali Oʻrta yoʻlak — taxminan 20–35 kun.</li><li>Gruziya yoki Turkiyagacha dengiz konteyneri va undan keyin quruqlik orqali — taxminan 30–45 kun.</li><li>Samolyot — odatda 2–5 kun.</li></ul>'
                    .'<p>Batafsil — <a href="/uz/directions/europe">Yevropadan yuk tashish</a>.</p>'
                    .'<h2>Janubiy Koreyadan</h2>'
                    .'<ul><li>Dengiz orqali Xitoy yoki Vladivostokkacha va undan keyin temir yoʻlda — taxminan 30–45 kun.</li><li>Inchxondan samolyot — odatda 2–5 kun.</li><li>Hujjat va namunalarni kuryerlik yetkazish — odatda 3–7 kun.</li></ul>'
                    .'<p>Batafsil — <a href="/uz/directions/south-korea">Koreyadan yuk yetkazish</a>.</p>'
                    .'<h2>Markaziy Osiyo boʻylab</h2>'
                    .'<ul><li>Olmaota — Toshkent furasi — odatda 1–3 kun.</li><li>Mintaqa boʻylab yigʻma yuk — yoʻnalishga qarab odatda 2–6 kun.</li></ul>'
                    .'<p>Batafsil — <a href="/uz/directions/kazakhstan-central-asia">Markaziy Osiyo boʻylab yuk tashish</a>.</p>'
                    .'<h2>Muddatga nima taʼsir qiladi</h2>'
                    .'<ul><li><strong>Transport turi.</strong> Samolyot eng tez, lekin qimmatroq; temir yoʻl va dengiz yirik partiyalar uchun foydaliroq, lekin uzoqroq. Transport turlarini <a href="/uz/solutions">xizmatlar</a> boʻlimida solishtiring.</li><li><strong>Partiyani yigʻish.</strong> <a href="/uz/solutions/groupage-cargo">Yigʻma yuk</a> mashina yoki konteyner toʻlguncha kutadi — bu bir necha kun qoʻshadi.</li><li><strong>Chegaralar.</strong> Chegara oʻtish joylaridagi navbatlar mavsumga va bayramlar oldidan oʻzgaradi.</li><li><strong>Hujjatlar.</strong> Invoysdagi xato yoki sertifikat yoʻqligi yukni bojxonada yoʻldan koʻra koʻproq ushlab qoladi.</li><li><strong>Yuk turi.</strong> <a href="/uz/solutions/dangerous-goods">Xavfli</a>, <a href="/uz/solutions/oversized-cargo">gabaritdan tashqari</a> va <a href="/uz/solutions/temperature-controlled-cargo">harorat rejimli</a> yuklar kelishuvlar va maxsus transportni talab qiladi.</li></ul>'
                    .'<h2>Vaqtni qanday yoʻqotmaslik kerak</h2>'
                    .'<ol><li>Joʻnatishdan oldin hujjatlarni tekshiring: invoys, qadoqlash varaqasi va qabul qiluvchi maʼlumotlari mos boʻlishi kerak.</li><li>TIF TN kodini va sertifikatlar kerakmi-yoʻqligini oldindan bilib oling — buni tovar uchun toʻlashdan oldin ham qilish mumkin. EGS Groupning <a href="/uz/solutions/customs-clearance">bojxona rasmiylashtiruvi</a> yordam beradi.</li><li>Ekspeditorga bitta sana emas, yetkazish oraligʻini bering: shunda reys tanlash va kutib qolmaslik osonroq.</li><li>Partiyaning shoshilinch qismini samolyotda, asosiy hajmini esa fura yoki temir yoʻlda joʻnating.</li><li>Yuqori mavsumda va bayramlar oldidan transportni oldindan band qiling.</li></ol>'
                    .'<p>Maqoladagi muddatlar taxminiy. Yukingiz uchun aniq muddat va narxni EGS Group menejeri 2 ish soati ichida aytadi — <a href="/uz/request-a-quote">hisob-kitobga ariza</a> qoldiring.</p>',
            ],
        ];
    }
}
