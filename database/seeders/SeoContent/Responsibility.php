<?php

namespace Database\Seeders\SeoContent;

/**
 * Draft of the "Who is responsible for the cargo" block of the solutions catalog (SEO/GEO plan): how a freight
 * forwarder differs from a carrier and who handles and answers for the cargo at every stage, in Russian, English and Uzbek.
 */
class Responsibility
{
    /**
     * The heading and the text next to it.
     *
     * @return array<string, array<string, string>>
     */
    public static function texts(): array
    {
        return [
            'responsibility_heading' => [
                'en' => "Who is responsible\nfor your cargo at every stage",
                'ru' => "Кто отвечает за груз\nна каждом этапе",
                'uz' => "Har bir bosqichda yuk\nuchun kim javobgar",
            ],
            'responsibility_text' => [
                'en' => 'EGS Group is a freight forwarder: we organise the whole shipment and bring in vetted carriers, warehouses and brokers for each leg. A carrier answers only for its own leg; under the forwarding contract we answer to you for the whole chain, from the supplier to your warehouse — you have one contract and one manager.',
                'ru' => 'EGS Group — экспедитор: мы организуем перевозку целиком и привлекаем проверенных перевозчиков, склады и брокеров на каждый участок. Перевозчик отвечает только за свой участок, а мы по договору транспортной экспедиции отвечаем перед вами за всю цепочку — от поставщика до вашего склада. У вас один договор и один менеджер.',
                'uz' => 'EGS Group — ekspeditor: tashishni toʻliq tashkil qilamiz va har bir qism uchun tekshirilgan tashuvchilar, omborlar va brokerlarni jalb qilamiz. Tashuvchi faqat oʻz qismi uchun javob beradi, biz esa transport-ekspeditsiya shartnomasi boʻyicha butun zanjir uchun — yetkazib beruvchidan omboringizgacha — sizning oldingizda javobgarmiz. Sizda bitta shartnoma va bitta menejer.',
            ],
        ];
    }

    /**
     * The stages of a shipment.
     *
     * @return list<array{stage: array<string, string>, performer: array<string, string>, egs_role: array<string, string>}>
     */
    public static function stages(): array
    {
        return [
            [
                'stage' => [
                    'en' => 'Request and quote',
                    'ru' => 'Заявка и расчёт',
                    'uz' => 'Soʻrov va hisob-kitob',
                ],
                'performer' => [
                    'en' => 'Your EGS Group manager',
                    'ru' => 'Ваш менеджер EGS Group',
                    'uz' => 'EGS Group menejeringiz',
                ],
                'egs_role' => [
                    'en' => 'The route, the transport, the transit time and the price, which we confirm in writing before the shipment starts.',
                    'ru' => 'Маршрут, вид транспорта, срок и цена — подтверждаем их письменно до начала перевозки.',
                    'uz' => 'Yoʻnalish, transport turi, muddat va narx — ularni tashish boshlanishidan oldin yozma tasdiqlaymiz.',
                ],
            ],
            [
                'stage' => [
                    'en' => 'Pickup from the supplier',
                    'ru' => 'Забор груза у поставщика',
                    'uz' => 'Yukni yetkazib beruvchidan olish',
                ],
                'performer' => [
                    'en' => 'A carrier chosen by EGS Group; the supplier loads the goods (depending on the Incoterms)',
                    'ru' => 'Перевозчик, которого подбирает EGS Group; погрузку обычно делает поставщик (по условиям Инкотермс)',
                    'uz' => 'EGS Group tanlagan tashuvchi; yuklashni odatda yetkazib beruvchi bajaradi (Inkoterms shartlariga koʻra)',
                ],
                'egs_role' => [
                    'en' => 'A vehicle on time, and a check of the packing, labels and documents before loading.',
                    'ru' => 'Подача машины в срок, проверка упаковки, маркировки и документов до загрузки.',
                    'uz' => 'Mashinani oʻz vaqtida yuborish, yuklashdan oldin qadoq, markirovka va hujjatlarni tekshirish.',
                ],
            ],
            [
                'stage' => [
                    'en' => 'Export clearance',
                    'ru' => 'Экспортное оформление',
                    'uz' => 'Eksport rasmiylashtiruvi',
                ],
                'performer' => [
                    'en' => 'A customs broker in the country of departure — our partner or the supplier’s, depending on the Incoterms',
                    'ru' => 'Таможенный брокер в стране отправления — наш партнёр или брокер поставщика, по условиям Инкотермс',
                    'uz' => 'Joʻnatish mamlakatidagi bojxona brokeri — hamkorimiz yoki yetkazib beruvchining brokeri, Inkoterms shartlariga koʻra',
                ],
                'egs_role' => [
                    'en' => 'Organising the clearance, checking the export documents and keeping it on schedule.',
                    'ru' => 'Организация оформления, проверка экспортных документов и контроль сроков.',
                    'uz' => 'Rasmiylashtiruvni tashkil qilish, eksport hujjatlarini tekshirish va muddatlarni nazorat qilish.',
                ],
            ],
            [
                'stage' => [
                    'en' => 'Consolidation and storage',
                    'ru' => 'Консолидация и хранение',
                    'uz' => 'Konsolidatsiya va saqlash',
                ],
                'performer' => [
                    'en' => 'A partner consolidation warehouse',
                    'ru' => 'Партнёрский склад консолидации',
                    'uz' => 'Hamkor konsolidatsiya ombori',
                ],
                'egs_role' => [
                    'en' => 'Receiving and weighing the goods, photos on request and putting the consignment together.',
                    'ru' => 'Приём и взвешивание товара, фото по запросу, сборка партии.',
                    'uz' => 'Tovarni qabul qilish va tortish, soʻrov boʻyicha surat, partiyani yigʻish.',
                ],
            ],
            [
                'stage' => [
                    'en' => 'Transport and transit',
                    'ru' => 'Перевозка и транзит',
                    'uz' => 'Tashish va tranzit',
                ],
                'performer' => [
                    'en' => 'The carrier: a trucking company, the railway, an airline or a shipping line',
                    'ru' => 'Перевозчик: автокомпания, железная дорога, авиакомпания или морская линия',
                    'uz' => 'Tashuvchi: avtokompaniya, temir yoʻl, aviakompaniya yoki dengiz liniyasi',
                ],
                'egs_role' => [
                    'en' => 'Tracking in our Zanjeer system, a status at every border and solving problems on the way.',
                    'ru' => 'Отслеживание в нашей системе Zanjeer, статус на каждой границе, решение проблем в пути.',
                    'uz' => 'Zanjeer tizimimizda kuzatish, har bir chegarada holat haqida xabar, yoʻldagi muammolarni hal qilish.',
                ],
            ],
            [
                'stage' => [
                    'en' => 'Customs clearance in Uzbekistan',
                    'ru' => 'Растаможка в Узбекистане',
                    'uz' => 'Oʻzbekistonda bojxona rasmiylashtiruvi',
                ],
                'performer' => [
                    'en' => 'EGS Group customs brokers; the consignee pays the duties and VAT',
                    'ru' => 'Таможенные брокеры EGS Group; пошлины и НДС оплачивает получатель',
                    'uz' => 'EGS Group bojxona brokerlari; boj toʻlovlari va QQSni qabul qiluvchi toʻlaydi',
                ],
                'egs_role' => [
                    'en' => 'The HS code, an estimate of the duties in advance, the declaration and the permits.',
                    'ru' => 'Код ТН ВЭД, заранее рассчитанные платежи, декларация и разрешительные документы.',
                    'uz' => 'TIF TN kodi, toʻlovlarni oldindan hisoblash, deklaratsiya va ruxsat hujjatlari.',
                ],
            ],
            [
                'stage' => [
                    'en' => 'Delivery to your door',
                    'ru' => 'Доставка до двери',
                    'uz' => 'Eshikkacha yetkazish',
                ],
                'performer' => [
                    'en' => 'A carrier chosen by EGS Group',
                    'ru' => 'Перевозчик, которого подбирает EGS Group',
                    'uz' => 'EGS Group tanlagan tashuvchi',
                ],
                'egs_role' => [
                    'en' => 'Delivery at the agreed time and handing over the cargo and the documents against signature.',
                    'ru' => 'Доставка к согласованному времени, передача груза и документов под подпись.',
                    'uz' => 'Kelishilgan vaqtda yetkazish, yuk va hujjatlarni imzo bilan topshirish.',
                ],
            ],
            [
                'stage' => [
                    'en' => 'If something goes wrong',
                    'ru' => 'Если что-то пошло не так',
                    'uz' => 'Agar nimadir notoʻgʻri ketsa',
                ],
                'performer' => [
                    'en' => 'EGS Group',
                    'ru' => 'EGS Group',
                    'uz' => 'EGS Group',
                ],
                'egs_role' => [
                    'en' => 'We tell you at once, offer a solution and pursue the claim with the carrier or the insurer. Carrier liability follows the contract and the CMR, SMGS and Montreal conventions; cargo insurance on request.',
                    'ru' => 'Сразу сообщаем, предлагаем решение и ведём претензию к перевозчику или страховой. Ответственность перевозчика — по договору и конвенциям CMR, СМГС, Монреальской; страхование груза — по запросу.',
                    'uz' => 'Darhol xabar beramiz, yechim taklif qilamiz va tashuvchi yoki sugʻurta kompaniyasiga daʼvo bilan shugʻullanamiz. Tashuvchining javobgarligi — shartnoma va CMR, SMGS, Monreal konvensiyalariga koʻra; yuk sugʻurtasi — soʻrov boʻyicha.',
                ],
            ],
        ];
    }
}
