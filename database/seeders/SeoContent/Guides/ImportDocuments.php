<?php

namespace Database\Seeders\SeoContent\Guides;

/**
 * Draft of the guide "Documents for importing goods into Uzbekistan" (SEO/GEO plan), in Russian, English and Uzbek.
 */
class ImportDocuments
{
    /**
     * @return array<string, mixed>
     */
    public static function post(): array
    {
        return [
            'slug' => 'documents-for-importing-goods-to-uzbekistan',
            'image' => 'news-shipping.jpg',
            'title' => [
                'en' => 'Documents for importing goods into Uzbekistan: a checklist for customs clearance',
                'ru' => 'Документы для ввоза товара в Узбекистан: список для растаможки',
                'uz' => 'Oʻzbekistonga tovar olib kirish uchun hujjatlar: bojxona rasmiylashtiruvi roʻyxati',
            ],
            'excerpt' => [
                'en' => 'The contract, the invoice, the transport document, certificates and permits: what customs asks for and who prepares each document.',
                'ru' => 'Контракт, инвойс, транспортный документ, сертификаты и разрешения: что спросит таможня и кто готовит каждый документ.',
                'uz' => 'Shartnoma, invoys, transport hujjati, sertifikatlar va ruxsatnomalar: bojxona nimani soʻraydi va har bir hujjatni kim tayyorlaydi.',
            ],
            'seo_title' => [
                'en' => 'Documents for Customs Clearance in Uzbekistan — EGS Group',
                'ru' => 'Документы для растаможки в Узбекистане: список — EGS Group',
                'uz' => 'Oʻzbekistonda bojxona uchun hujjatlar roʻyxati — EGS Group',
            ],
            'seo_description' => [
                'en' => 'Which documents you need to import goods into Uzbekistan: the contract, invoice, packing list, CMR or AWB, certificate of origin, certificates and permits.',
                'ru' => 'Какие документы нужны для ввоза товара в Узбекистан: контракт, инвойс, упаковочный лист, CMR или AWB, сертификат происхождения, сертификаты и разрешения.',
                'uz' => 'Oʻzbekistonga tovar olib kirish uchun hujjatlar: shartnoma, invoys, qadoqlash varaqasi, CMR yoki AWB, kelib chiqish sertifikati, sertifikatlar va ruxsatnomalar.',
            ],
            'content' => [
                'ru' => '<p>Груз задерживается на таможне чаще из-за документов, чем из-за дороги. Ниже — документы, которые обычно нужны для ввоза товара в Узбекистан, и кто их готовит. Точный список зависит от товара, его кода ТН ВЭД и страны происхождения, поэтому окончательно его проверяет таможенный брокер до отправки груза.</p>'
                    .'<h2>Базовый комплект для любой поставки</h2>'
                    .'<ul><li><strong>Внешнеторговый контракт</strong> с поставщиком. Импортные контракты регистрируются в Единой электронной информационной системе внешнеторговых операций (ЕЭИСВО) — это делает получатель до ввоза.</li><li><strong>Инвойс (счёт-фактура)</strong> — наименование товара, количество, цена, условия поставки Инкотермс. Данные должны совпадать с контрактом.</li><li><strong>Упаковочный лист</strong> — количество мест, вес брутто и нетто, что лежит в каждом месте.</li><li><strong>Транспортный документ</strong> — для автоперевозки международная накладная CMR, для железной дороги накладная СМГС, для авиа авианакладная (AWB), для моря коносамент (B/L).</li><li><strong>Документы получателя</strong> — данные компании, ИНН и договор с таможенным брокером или доверенность.</li></ul>'
                    .'<h2>Документы, которые влияют на пошлину</h2>'
                    .'<ul><li><strong>Сертификат происхождения.</strong> Для товаров из стран СНГ сертификат формы СТ-1 даёт право на ввоз без пошлины по соглашению о свободной торговле. Без сертификата ставка может оказаться выше.</li><li><strong>Документы о стоимости</strong> — платёжные документы, прайс-листы, расчёт транспортных расходов. Они подтверждают таможенную стоимость, если у инспектора появятся вопросы.</li></ul>'
                    .'<h2>Сертификаты и разрешения для отдельных товаров</h2>'
                    .'<ul><li><strong>Сертификат соответствия</strong> — для товаров, которые подлежат обязательной сертификации в Узбекистане: электроника, стройматериалы, детские товары, часть продуктов и другие.</li><li><strong>Фитосанитарный сертификат</strong> — для растений, фруктов, овощей, зерна и древесины. Его выдают в стране отправления.</li><li><strong>Ветеринарный сертификат</strong> — для продукции животного происхождения.</li><li><strong>Санитарно-эпидемиологическое заключение</strong> — для части продуктов питания, косметики и товаров для детей.</li><li><strong>Разрешения и лицензии</strong> — для лекарств и медизделий, опасных грузов, товаров двойного назначения и других товаров с особым порядком ввоза.</li></ul>'
                    .'<p>Если груз опасный, понадобятся ещё паспорт безопасности (SDS) и документы по правилам перевозки — подробнее на странице <a href="/solutions/dangerous-goods">перевозки опасных грузов</a>. Для продуктов и лекарств важны и условия перевозки — см. <a href="/solutions/temperature-controlled-cargo">перевозки с температурным режимом</a>.</p>'
                    .'<h2>Документы в пути</h2>'
                    .'<p>Чтобы груз прошёл транзитные страны, оформляются экспортная декларация в стране отправления (в ЕС — EX-1), транзитная декларация или книжка МДП (TIR). Что делает каждый из этих документов, мы разобрали в гайде «<a href="/news/cmr-tir-ex-1-a-simple-guide-to-transport-documents">CMR, TIR, EX-1: простой гид по транспортным документам</a>».</p>'
                    .'<h2>Таможенная декларация</h2>'
                    .'<p>На основании этих документов брокер заполняет электронную таможенную декларацию: указывает код ТН ВЭД, таможенную стоимость, страну происхождения и рассчитывает пошлину, акциз, НДС и таможенный сбор. После оплаты платежей и проверки таможня выпускает товар. Как считаются платежи и стоимость перевозки, мы рассказали в статье «<a href="/news/how-freight-cost-to-uzbekistan-is-calculated">Как рассчитывается стоимость грузоперевозки в Узбекистан</a>».</p>'
                    .'<h2>Частые ошибки</h2>'
                    .'<ul><li>Наименование товара в инвойсе слишком общее («запчасти», «одежда») — таможня не может определить код ТН ВЭД.</li><li>Вес и количество мест в инвойсе, упаковочном листе и транспортном документе не совпадают.</li><li>Контракт не зарегистрирован или условия поставки в нём отличаются от инвойса.</li><li>Сертификат оформлен на другого получателя или на другую модель товара.</li><li>Сертификат происхождения не приложен, хотя товар мог ввозиться без пошлины.</li></ul>'
                    .'<h2>Кто всё это проверит</h2>'
                    .'<p>Таможенные брокеры EGS Group проверяют документы ещё до отправки груза: подбирают код ТН ВЭД, говорят, какие сертификаты и разрешения нужны, заранее рассчитывают платежи и оформляют декларацию в Ташкенте. Подробнее — на странице <a href="/solutions/customs-clearance">таможенного оформления</a>. Пришлите инвойс и описание товара — менеджер ответит в течение 2 рабочих часов: <a href="/request-a-quote">оставить заявку</a>.</p>',
                'en' => '<p>Cargo gets held at customs because of documents more often than because of the road. Below are the documents usually needed to import goods into Uzbekistan and who prepares them. The exact list depends on the goods, their HS code and the country of origin, so a customs broker makes the final check before the cargo leaves.</p>'
                    .'<h2>The basic set for any shipment</h2>'
                    .'<ul><li><strong>The foreign trade contract</strong> with the supplier. Import contracts are registered in the Unified Electronic Information System for Foreign Trade Operations (EEISVO) — the importer does this before the goods arrive.</li><li><strong>The commercial invoice</strong> — the description of the goods, quantity, price and Incoterms. It must match the contract.</li><li><strong>The packing list</strong> — the number of packages, gross and net weight and what is in each package.</li><li><strong>The transport document</strong> — the CMR consignment note for road freight, the SMGS waybill for rail, the air waybill (AWB) for air and the bill of lading (B/L) for sea.</li><li><strong>The consignee’s documents</strong> — company details, taxpayer ID and the contract with the customs broker or a power of attorney.</li></ul>'
                    .'<h2>Documents that affect the duty</h2>'
                    .'<ul><li><strong>Certificate of origin.</strong> For goods from CIS countries, an ST-1 certificate allows duty-free import under the free trade agreement. Without a certificate the rate may be higher.</li><li><strong>Proof of value</strong> — payment documents, price lists and the freight calculation. They support the customs value if the inspector has questions.</li></ul>'
                    .'<h2>Certificates and permits for certain goods</h2>'
                    .'<ul><li><strong>Certificate of conformity</strong> — for goods subject to mandatory certification in Uzbekistan: electronics, building materials, children’s goods, some food products and others.</li><li><strong>Phytosanitary certificate</strong> — for plants, fruit, vegetables, grain and timber. It is issued in the country of departure.</li><li><strong>Veterinary certificate</strong> — for products of animal origin.</li><li><strong>Sanitary and epidemiological conclusion</strong> — for some food, cosmetics and children’s goods.</li><li><strong>Permits and licences</strong> — for medicines and medical devices, dangerous goods, dual-use items and other goods with a special import procedure.</li></ul>'
                    .'<p>Dangerous goods also need a safety data sheet (SDS) and documents under the transport rules — see <a href="/en/solutions/dangerous-goods">dangerous goods transport</a>. For food and medicines the transport conditions matter too — see <a href="/en/solutions/temperature-controlled-cargo">temperature-controlled cargo</a>.</p>'
                    .'<h2>Documents on the way</h2>'
                    .'<p>To cross the transit countries, the cargo needs an export declaration in the country of departure (EX-1 in the EU) and a transit declaration or a TIR carnet. What each of them does is explained in our guide “<a href="/en/news/cmr-tir-ex-1-a-simple-guide-to-transport-documents">CMR, TIR, EX-1: a simple guide to transport documents</a>”.</p>'
                    .'<h2>The customs declaration</h2>'
                    .'<p>Based on these documents, the broker files the electronic customs declaration: the HS code, the customs value and the country of origin, and calculates the duty, excise, VAT and customs fee. Once the payments are made and the checks are done, customs releases the goods. How the payments and the freight are calculated is explained in “<a href="/en/news/how-freight-cost-to-uzbekistan-is-calculated">How the cost of freight to Uzbekistan is calculated</a>”.</p>'
                    .'<h2>Common mistakes</h2>'
                    .'<ul><li>The description in the invoice is too general (“spare parts”, “clothes”), so customs cannot determine the HS code.</li><li>The weight and the number of packages differ between the invoice, the packing list and the transport document.</li><li>The contract is not registered, or its terms of delivery differ from the invoice.</li><li>The certificate is issued to another consignee or for another model.</li><li>The certificate of origin is missing, although the goods could have been imported duty-free.</li></ul>'
                    .'<h2>Who checks all this</h2>'
                    .'<p>EGS Group customs brokers check the documents before the cargo leaves: they find the HS code, tell you which certificates and permits you need, estimate the payments in advance and file the declaration in Tashkent. More on the <a href="/en/solutions/customs-clearance">customs clearance</a> page. Send us the invoice and a description of the goods and a manager will reply within 2 working hours: <a href="/en/request-a-quote">request a quote</a>.</p>',
                'uz' => '<p>Yuk bojxonada yoʻl sababli emas, koʻpincha hujjatlar sababli ushlanib qoladi. Quyida Oʻzbekistonga tovar olib kirish uchun odatda kerak boʻladigan hujjatlar va ularni kim tayyorlashi keltirilgan. Aniq roʻyxat tovarga, uning TIF TN kodiga va kelib chiqish mamlakatiga bogʻliq, shuning uchun uni yakuniy tarzda yuk joʻnatilishidan oldin bojxona brokeri tekshiradi.</p>'
                    .'<h2>Har qanday yetkazib berish uchun asosiy toʻplam</h2>'
                    .'<ul><li><strong>Tashqi savdo shartnomasi</strong> yetkazib beruvchi bilan. Import shartnomalari Tashqi savdo operatsiyalari yagona elektron axborot tizimida (YEAIT) roʻyxatdan oʻtkaziladi — buni qabul qiluvchi olib kirishdan oldin qiladi.</li><li><strong>Invoys (hisob-faktura)</strong> — tovar nomi, miqdori, narxi, Inkoterms yetkazib berish shartlari. Maʼlumotlar shartnoma bilan mos boʻlishi kerak.</li><li><strong>Qadoqlash varaqasi</strong> — joylar soni, brutto va netto ogʻirlik, har bir joyda nima borligi.</li><li><strong>Transport hujjati</strong> — avtotashish uchun xalqaro CMR yuk xati, temir yoʻl uchun SMGS yuk xati, havo uchun aviayuk xati (AWB), dengiz uchun konosament (B/L).</li><li><strong>Qabul qiluvchi hujjatlari</strong> — kompaniya maʼlumotlari, STIR va bojxona brokeri bilan shartnoma yoki ishonchnoma.</li></ul>'
                    .'<h2>Bojga taʼsir qiladigan hujjatlar</h2>'
                    .'<ul><li><strong>Kelib chiqish sertifikati.</strong> MDH mamlakatlari tovarlari uchun ST-1 shaklidagi sertifikat erkin savdo bitimi boʻyicha bojsiz olib kirish huquqini beradi. Sertifikatsiz stavka yuqoriroq boʻlishi mumkin.</li><li><strong>Qiymat haqidagi hujjatlar</strong> — toʻlov hujjatlari, narx varaqalari, transport xarajatlari hisob-kitobi. Inspektorda savollar tugʻilsa, ular bojxona qiymatini tasdiqlaydi.</li></ul>'
                    .'<h2>Ayrim tovarlar uchun sertifikat va ruxsatnomalar</h2>'
                    .'<ul><li><strong>Muvofiqlik sertifikati</strong> — Oʻzbekistonda majburiy sertifikatlanadigan tovarlar uchun: elektronika, qurilish materiallari, bolalar tovarlari, ayrim oziq-ovqat mahsulotlari va boshqalar.</li><li><strong>Fitosanitariya sertifikati</strong> — oʻsimliklar, meva, sabzavot, don va yogʻoch uchun. U joʻnatish mamlakatida beriladi.</li><li><strong>Veterinariya sertifikati</strong> — hayvonot mahsulotlari uchun.</li><li><strong>Sanitariya-epidemiologiya xulosasi</strong> — ayrim oziq-ovqat, kosmetika va bolalar tovarlari uchun.</li><li><strong>Ruxsatnoma va litsenziyalar</strong> — dori-darmon va tibbiy buyumlar, xavfli yuklar, ikki tomonlama maqsadli tovarlar va olib kirishning alohida tartibi boʻlgan boshqa tovarlar uchun.</li></ul>'
                    .'<p>Yuk xavfli boʻlsa, xavfsizlik pasporti (SDS) va tashish qoidalari boʻyicha hujjatlar ham kerak — batafsil <a href="/uz/solutions/dangerous-goods">xavfli yuklarni tashish</a> sahifasida. Oziq-ovqat va dori-darmon uchun tashish sharoitlari ham muhim — <a href="/uz/solutions/temperature-controlled-cargo">harorat rejimli yuk tashish</a>ga qarang.</p>'
                    .'<h2>Yoʻldagi hujjatlar</h2>'
                    .'<p>Yuk tranzit mamlakatlardan oʻtishi uchun joʻnatish mamlakatida eksport deklaratsiyasi (YeIda — EX-1), tranzit deklaratsiyasi yoki TIR kitobchasi rasmiylashtiriladi. Ularning har biri nima qilishini «<a href="/uz/news/cmr-tir-ex-1-a-simple-guide-to-transport-documents">CMR, TIR, EX-1: transport hujjatlari boʻyicha oddiy qoʻllanma</a>»da tushuntirganmiz.</p>'
                    .'<h2>Bojxona deklaratsiyasi</h2>'
                    .'<p>Shu hujjatlar asosida broker elektron bojxona deklaratsiyasini toʻldiradi: TIF TN kodi, bojxona qiymati, kelib chiqish mamlakatini koʻrsatadi va boj, aksiz, QQS hamda bojxona yigʻimini hisoblaydi. Toʻlovlar toʻlangan va tekshiruv oʻtgandan keyin bojxona tovarni chiqaradi. Toʻlovlar va tashish narxi qanday hisoblanishini «<a href="/uz/news/how-freight-cost-to-uzbekistan-is-calculated">Oʻzbekistonga yuk tashish narxi qanday hisoblanadi</a>» maqolasida aytib berganmiz.</p>'
                    .'<h2>Koʻp uchraydigan xatolar</h2>'
                    .'<ul><li>Invoysdagi tovar nomi juda umumiy («ehtiyot qismlar», «kiyim») — bojxona TIF TN kodini aniqlay olmaydi.</li><li>Invoys, qadoqlash varaqasi va transport hujjatidagi ogʻirlik va joylar soni mos kelmaydi.</li><li>Shartnoma roʻyxatdan oʻtkazilmagan yoki undagi yetkazib berish shartlari invoysdan farq qiladi.</li><li>Sertifikat boshqa qabul qiluvchiga yoki tovarning boshqa modeliga rasmiylashtirilgan.</li><li>Tovar bojsiz olib kirilishi mumkin boʻlsa-da, kelib chiqish sertifikati ilova qilinmagan.</li></ul>'
                    .'<h2>Bularning barchasini kim tekshiradi</h2>'
                    .'<p>EGS Group bojxona brokerlari hujjatlarni yuk joʻnatilishidan oldin tekshiradi: TIF TN kodini tanlaydi, qanday sertifikat va ruxsatnomalar kerakligini aytadi, toʻlovlarni oldindan hisoblaydi va Toshkentda deklaratsiyani rasmiylashtiradi. Batafsil — <a href="/uz/solutions/customs-clearance">bojxona rasmiylashtiruvi</a> sahifasida. Invoys va tovar tavsifini yuboring — menejer 2 ish soati ichida javob beradi: <a href="/uz/request-a-quote">ariza qoldirish</a>.</p>',
            ],
        ];
    }
}
