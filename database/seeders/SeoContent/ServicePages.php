<?php

namespace Database\Seeders\SeoContent;

/**
 * Drafts of the new service pages of the SEO/GEO plan, in Russian, English and Uzbek. The team checks them in the
 * admin panel; figures marked in plan/SEO-PLAN.md still need the company's confirmation.
 */
class ServicePages
{
    /**
     * Customs clearance: a service of its own (the old website had a page for it) that people search for directly.
     *
     * @return array<string, mixed>
     */
    public static function customsClearance(): array
    {
        return [
            'slug' => 'customs-clearance',
            'icon' => 'document',
            'title' => [
                'en' => 'Customs Clearance',
                'ru' => 'Таможенное оформление',
                'uz' => 'Bojxona rasmiylashtiruvi',
            ],
            'description' => [
                'en' => 'Import, export and transit clearance end to end: declarations, HS codes, duty calculation and certificates, handled by our customs brokers.',
                'ru' => 'Импорт, экспорт и транзит под ключ: декларации, коды ТН ВЭД, расчёт пошлин и сертификаты — силами наших таможенных брокеров.',
                'uz' => 'Import, eksport va tranzit uchun toʻliq xizmat: deklaratsiyalar, TIF TN kodlari, boj toʻlovlarini hisoblash va sertifikatlar — bojxona brokerlarimiz tomonidan.',
            ],
            'summary' => [
                'en' => 'Customs clearance of imports, exports and transit in Uzbekistan: declarations, HS codes, duties and certificates.',
                'ru' => 'Таможенное оформление импорта, экспорта и транзита в Узбекистане: декларации, ТН ВЭД, пошлины, сертификаты.',
                'uz' => 'Oʻzbekistonda import, eksport va tranzitni bojxona rasmiylashtiruvi: deklaratsiyalar, TIF TN, bojlar, sertifikatlar.',
            ],
            'intro' => [
                'en' => 'We clear your cargo through Uzbek customs on import, export and transit: we prepare the declaration, classify the goods, calculate duties and VAT in advance and obtain the certificates they need.',
                'ru' => 'Оформим ваш груз на таможне Узбекистана при импорте, экспорте и транзите: подготовим декларацию, подберём код ТН ВЭД, заранее рассчитаем пошлины и НДС и получим нужные сертификаты.',
                'uz' => 'Yukingizni Oʻzbekiston bojxonasida import, eksport va tranzitda rasmiylashtiramiz: deklaratsiyani tayyorlaymiz, TIF TN kodini tanlaymiz, boj va QQSni oldindan hisoblaymiz hamda kerakli sertifikatlarni olamiz.',
            ],
            'transit_time' => [
                'en' => 'From 1 business day',
                'ru' => 'от 1 рабочего дня',
                'uz' => '1 ish kunidan',
            ],
            'best_for' => [
                'en' => 'Importers and exporters',
                'ru' => 'Импортёры и экспортёры',
                'uz' => 'Importchilar va eksportchilar',
            ],
            'overview_heading' => [
                'en' => 'Customs is the most common reason cargo gets stuck. We take it off your hands.',
                'ru' => 'Таможня — самая частая причина задержки груза. Мы берём её на себя.',
                'uz' => 'Bojxona — yuk kechikishining eng koʻp uchraydigan sababi. Biz uni oʻz zimmamizga olamiz.',
            ],
            'overview_body' => [
                'en' => "Customs clearance means declaring the goods, calculating and paying the customs charges and obtaining the permits without which cargo is not released at the border or the customs post. EGS Group clears imports, exports and transit in Uzbekistan and coordinates clearance in the countries of departure and transit — China, Kazakhstan, Russia, Turkey and the EU.\n\nThe work starts before the cargo leaves. A broker reviews the contract, the invoice and the packing list, classifies the goods under the HS code and calculates the customs duty, excise and VAT. You know the full cost of the import in advance, with no surprises at the post.\n\nWe then check whether the goods need certificates of conformity, phytosanitary or veterinary documents or product marking, and help you obtain them. We prepare and file the electronic declaration and follow the cargo at the customs post until it is released.\n\nFor transit through Uzbekistan we issue the transit declaration and work with TIR carnets; for exports we prepare the export declaration and the documents that confirm the zero VAT rate.\n\nClearance can be ordered on its own or together with transport. Then one manager is responsible for the whole journey — from the shipper’s warehouse through customs to your door.",
                'ru' => "Таможенное оформление — это декларирование товара, расчёт и уплата таможенных платежей и получение разрешений, без которых груз не выпустят на границе или на таможенном посту. EGS Group оформляет импорт, экспорт и транзит в Узбекистане и координирует оформление в странах отправления и транзита — в Китае, Казахстане, России, Турции и ЕС.\n\nРабота начинается до отправки груза. Брокер изучает контракт, инвойс и упаковочный лист, подбирает код ТН ВЭД и рассчитывает таможенную пошлину, акциз и НДС. Вы заранее знаете полную стоимость ввоза и не получаете сюрпризов на посту.\n\nЗатем мы проверяем, нужны ли товару сертификаты соответствия, фитосанитарные или ветеринарные документы, маркировка, и помогаем их получить. Готовим и подаём электронную декларацию и сопровождаем груз на посту до выпуска.\n\nДля транзита через Узбекистан оформляем транзитную декларацию и работаем с книжками МДП (TIR), для экспорта — готовим экспортную декларацию и документы для подтверждения нулевой ставки НДС.\n\nОформление можно заказать отдельно или вместе с перевозкой. Тогда за весь путь груза — от склада отправителя через таможню до вашего склада — отвечает один менеджер.",
                'uz' => "Bojxona rasmiylashtiruvi — bu tovarni deklaratsiya qilish, bojxona toʻlovlarini hisoblash va toʻlash hamda ruxsatnomalarni olish; ularsiz yuk chegarada yoki bojxona postida chiqarilmaydi. EGS Group Oʻzbekistonda import, eksport va tranzitni rasmiylashtiradi hamda joʻnatish va tranzit davlatlarida — Xitoy, Qozogʻiston, Rossiya, Turkiya va Yevropa Ittifoqida rasmiylashtirishni muvofiqlashtiradi.\n\nIsh yuk joʻnatilishidan oldin boshlanadi. Broker shartnoma, invoys va qadoqlash roʻyxatini oʻrganadi, TIF TN kodini tanlaydi hamda bojxona boji, aksiz va QQSni hisoblaydi. Siz olib kirishning toʻliq narxini oldindan bilasiz va postda kutilmagan holatlar boʻlmaydi.\n\nKeyin tovarga muvofiqlik sertifikatlari, fitosanitariya yoki veterinariya hujjatlari, markirovka kerakligini tekshiramiz va ularni olishga yordam beramiz. Elektron deklaratsiyani tayyorlab topshiramiz va yukni postda chiqarilgunga qadar kuzatib boramiz.\n\nOʻzbekiston orqali tranzit uchun tranzit deklaratsiyasini rasmiylashtiramiz va TIR kitobchalari bilan ishlaymiz, eksport uchun esa eksport deklaratsiyasi va QQSning nol stavkasini tasdiqlovchi hujjatlarni tayyorlaymiz.\n\nRasmiylashtirishni alohida yoki tashish bilan birga buyurtma qilish mumkin. Unda yukning butun yoʻli uchun — joʻnatuvchi omboridan bojxona orqali sizning omboringizgacha — bitta menejer javob beradi.",
            ],
            'facts' => [
                ['label' => ['en' => 'Clearance time', 'ru' => 'Срок оформления', 'uz' => 'Rasmiylashtirish muddati'], 'value' => ['en' => 'From 1 business day', 'ru' => 'от 1 рабочего дня', 'uz' => '1 ish kunidan']],
                ['label' => ['en' => 'Regimes', 'ru' => 'Режимы', 'uz' => 'Rejimlar'], 'value' => ['en' => 'Import, export, transit', 'ru' => 'Импорт, экспорт, транзит', 'uz' => 'Import, eksport, tranzit']],
                ['label' => ['en' => 'Documents', 'ru' => 'Документы', 'uz' => 'Hujjatlar'], 'value' => ['en' => 'Declaration, HS code, certificates', 'ru' => 'Декларация, ТН ВЭД, сертификаты', 'uz' => 'Deklaratsiya, TIF TN, sertifikatlar']],
            ],
            'advantages_heading' => [
                'en' => "Why clear customs\nwith EGS.",
                'ru' => "Почему таможню\nдоверяют EGS.",
                'uz' => "Nega bojxonani\nEGSga ishonishadi.",
            ],
            'advantages_intro' => [
                'en' => 'Brokers who know both the rules and the customs posts.',
                'ru' => 'Брокеры, которые знают и правила, и таможенные посты.',
                'uz' => 'Qoidalarni ham, bojxona postlarini ham biladigan brokerlar.',
            ],
            'advantages' => [
                static::card('document', ['Error-free declarations', 'We check the documents before shipping, so a typo in the invoice or a wrong code does not hold up the cargo.'], ['Декларация без ошибок', 'Проверяем документы до отправки, чтобы груз не задержали из-за опечатки в инвойсе или неверного кода.'], ['Xatosiz deklaratsiya', 'Hujjatlarni joʻnatishdan oldin tekshiramiz, shunda invoysdagi xato yoki notoʻgʻri kod tufayli yuk ushlanib qolmaydi.']),
                static::card('tag', ['Charges known in advance', 'We calculate duty, excise and VAT before shipping, so you plan the budget without surprises.'], ['Платежи известны заранее', 'Рассчитываем пошлину, акциз и НДС до отправки — вы планируете бюджет без сюрпризов.'], ['Toʻlovlar oldindan maʼlum', 'Boj, aksiz va QQSni joʻnatishdan oldin hisoblaymiz — byudjetni kutilmagan xarajatlarsiz rejalashtirasiz.']),
                static::card('shield-check', ['Certificates and permits', 'We tell you which documents your goods need and help you obtain them.'], ['Сертификаты и разрешения', 'Подскажем, какие документы нужны вашему товару, и поможем их получить.'], ['Sertifikatlar va ruxsatnomalar', 'Tovaringizga qaysi hujjatlar kerakligini aytamiz va ularni olishga yordam beramiz.']),
                static::card('route', ['Import, export and transit', 'We handle every regime in Uzbekistan and coordinate customs in the countries of departure and transit.'], ['Импорт, экспорт и транзит', 'Оформляем все режимы в Узбекистане и координируем таможню в странах отправления и транзита.'], ['Import, eksport va tranzit', 'Oʻzbekistonda barcha rejimlarni rasmiylashtiramiz va joʻnatish hamda tranzit davlatlarida bojxonani muvofiqlashtiramiz.']),
                static::card('users', ['One manager', 'When we also carry the cargo, one person runs both transport and customs — no hand-offs between contractors.'], ['Один менеджер', 'Если груз везём мы, перевозку и таможню ведёт один человек — без передачи между подрядчиками.'], ['Bitta menejer', 'Yukni biz tashisak, tashish va bojxonani bitta odam olib boradi — pudratchilar oʻrtasida uzatishlarsiz.']),
                static::card('clock', ['Support at the post', 'We follow the cargo at the customs post until release and report every step right away.'], ['Сопровождение на посту', 'Следим за грузом на таможенном посту до выпуска и сразу сообщаем о каждом шаге.'], ['Postda kuzatuv', 'Yukni bojxona postida chiqarilgunga qadar kuzatamiz va har bir qadam haqida darhol xabar beramiz.']),
            ],
            'quote_heading' => [
                'en' => 'We will calculate the customs charges for your cargo.',
                'ru' => 'Рассчитаем таможенные платежи для вашего груза.',
                'uz' => 'Yukingiz uchun bojxona toʻlovlarini hisoblab beramiz.',
            ],
            'faqs' => [
                static::faq(
                    ['Which documents are needed to clear imports into Uzbekistan?', 'Usually the foreign trade contract, the invoice, the packing list, the transport document (CMR, bill of lading or air waybill) and the certificate of origin. Depending on the goods, certificates of conformity or phytosanitary and veterinary documents are added. An EGS Group broker makes the exact list from your contract and invoice.'],
                    ['Какие документы нужны для таможенного оформления импорта в Узбекистан?', 'Обычно нужны внешнеторговый контракт, инвойс, упаковочный лист, транспортный документ (CMR, коносамент или авианакладная) и сертификат происхождения. В зависимости от товара добавляются сертификаты соответствия, фитосанитарные или ветеринарные документы. Точный список брокер EGS Group составит по вашему контракту и инвойсу.'],
                    ['Oʻzbekistonga importni bojxona rasmiylashtiruvi uchun qanday hujjatlar kerak?', 'Odatda tashqi savdo shartnomasi, invoys, qadoqlash roʻyxati, transport hujjati (CMR, konosament yoki aviayuk xati) va kelib chiqish sertifikati kerak. Tovarga qarab muvofiqlik sertifikatlari, fitosanitariya yoki veterinariya hujjatlari qoʻshiladi. Aniq roʻyxatni EGS Group brokeri shartnoma va invoysingiz asosida tuzadi.'],
                ),
                static::faq(
                    ['How much does customs clearance cost?', 'The cost is the customs charges — duty, excise, VAT and fees, which depend on the HS code and the customs value of the goods — plus the broker’s fee. We calculate the charges in advance from the invoice: send a request and your manager will send you the calculation.'],
                    ['Сколько стоит растаможка груза?', 'Стоимость складывается из таможенных платежей — пошлины, акциза, НДС и сборов, которые зависят от кода ТН ВЭД и таможенной стоимости товара, — и стоимости услуг брокера. Мы заранее рассчитываем платежи по инвойсу: отправьте заявку, и менеджер пришлёт расчёт.'],
                    ['Yukni bojxonadan rasmiylashtirish qancha turadi?', 'Narx bojxona toʻlovlari — TIF TN kodi va tovarning bojxona qiymatiga bogʻliq boj, aksiz, QQS va yigʻimlar — hamda broker xizmati narxidan iborat. Toʻlovlarni invoys boʻyicha oldindan hisoblaymiz: soʻrov yuboring, menejer hisob-kitobni yuboradi.'],
                ),
                static::faq(
                    ['How long does customs clearance take?', 'When the documents are ready and the goods need no extra permits, clearance usually takes from one business day. Certification or an inspection can add time, which is why we check the documents before the cargo leaves.'],
                    ['Сколько времени занимает таможенное оформление?', 'Если документы готовы и товару не нужны дополнительные разрешения, оформление обычно занимает от одного рабочего дня. Сертификация или досмотр могут добавить время, поэтому мы проверяем документы ещё до отправки груза.'],
                    ['Bojxona rasmiylashtiruvi qancha vaqt oladi?', 'Hujjatlar tayyor boʻlsa va tovarga qoʻshimcha ruxsatnomalar kerak boʻlmasa, rasmiylashtirish odatda bir ish kunidan boshlanadi. Sertifikatlash yoki koʻrik vaqtni uzaytirishi mumkin, shuning uchun hujjatlarni yuk joʻnatilishidan oldin tekshiramiz.'],
                ),
                static::faq(
                    ['How is the HS code of the goods chosen?', 'The code depends on what the goods are made of, what they are for and their specifications. A wrong code changes the duty rate and can lead to a fine, so the broker classifies the goods from their description and technical documents.'],
                    ['Как подобрать код ТН ВЭД?', 'Код зависит от состава, назначения и характеристик товара. Ошибка в коде меняет ставку пошлины и может привести к штрафу, поэтому код подбирает брокер по описанию товара и технической документации.'],
                    ['TIF TN kodi qanday tanlanadi?', 'Kod tovarning tarkibi, vazifasi va xususiyatlariga bogʻliq. Koddagi xato boj stavkasini oʻzgartiradi va jarimaga olib kelishi mumkin, shuning uchun kodni broker tovar tavsifi va texnik hujjatlari asosida tanlaydi.'],
                ),
                static::faq(
                    ['Can I order customs clearance without transport?', 'Yes. We clear cargo carried by other companies and, if needed, also deliver it from the customs post to your warehouse.'],
                    ['Можно ли заказать только таможенное оформление без перевозки?', 'Да. Мы оформляем грузы, которые везёт другой перевозчик, а при необходимости доставим груз от поста до вашего склада.'],
                    ['Faqat bojxona rasmiylashtiruvini tashishsiz buyurtma qilsa boʻladimi?', 'Ha. Boshqa tashuvchi olib kelayotgan yuklarni ham rasmiylashtiramiz, kerak boʻlsa yukni postdan omboringizgacha yetkazamiz.'],
                ),
                static::faq(
                    ['Do you handle transit through Uzbekistan?', 'Yes. We issue transit declarations and handle TIR carnet shipments for cargo crossing Uzbekistan to neighbouring countries.'],
                    ['Оформляете ли вы транзит через Узбекистан?', 'Да. Оформляем транзитные декларации и перевозки по книжке МДП (TIR) для грузов, которые следуют через Узбекистан в соседние страны.'],
                    ['Oʻzbekiston orqali tranzitni rasmiylashtirasizmi?', 'Ha. Oʻzbekiston orqali qoʻshni davlatlarga oʻtadigan yuklar uchun tranzit deklaratsiyalari va TIR kitobchasi boʻyicha tashishlarni rasmiylashtiramiz.'],
                ),
            ],
            'seo_title' => [
                'en' => 'Customs Clearance in Uzbekistan — EGS Group',
                'ru' => 'Таможенное оформление грузов в Ташкенте — EGS Group',
                'uz' => 'Toshkentda bojxona rasmiylashtiruvi — EGS Group',
            ],
            'seo_description' => [
                'en' => 'Import, export and transit clearance in Uzbekistan: HS codes, duty and VAT calculation, certificates and declarations by EGS Group brokers in Tashkent.',
                'ru' => 'Растаможка импорта, экспорт и транзит в Узбекистане: подбор ТН ВЭД, расчёт пошлин и НДС, сертификаты и декларации. Брокеры EGS Group в Ташкенте.',
                'uz' => 'Oʻzbekistonda import, eksport va tranzitni rasmiylashtirish: TIF TN, boj va QQS hisobi, sertifikatlar, deklaratsiyalar. Toshkentdagi EGS Group brokerlari.',
            ],
        ];
    }

    /**
     * An advantage card: its icon and [title, text] in English, Russian and Uzbek.
     *
     * @param  array{0: string, 1: string}  $en
     * @param  array{0: string, 1: string}  $ru
     * @param  array{0: string, 1: string}  $uz
     * @return array{icon: string, title: array<string, string>, text: array<string, string>}
     */
    public static function card(string $icon, array $en, array $ru, array $uz): array
    {
        return [
            'icon' => $icon,
            'title' => ['en' => $en[0], 'ru' => $ru[0], 'uz' => $uz[0]],
            'text' => ['en' => $en[1], 'ru' => $ru[1], 'uz' => $uz[1]],
        ];
    }

    /**
     * A question with its answer: [question, answer] in English, Russian and Uzbek.
     *
     * @param  array{0: string, 1: string}  $en
     * @param  array{0: string, 1: string}  $ru
     * @param  array{0: string, 1: string}  $uz
     * @return array{question: array<string, string>, answer: array<string, string>}
     */
    public static function faq(array $en, array $ru, array $uz): array
    {
        return [
            'question' => ['en' => $en[0], 'ru' => $ru[0], 'uz' => $uz[0]],
            'answer' => ['en' => $en[1], 'ru' => $ru[1], 'uz' => $uz[1]],
        ];
    }
}
