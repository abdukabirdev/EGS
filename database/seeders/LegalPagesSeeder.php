<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsSiteContent;
use Illuminate\Database\Seeder;

/**
 * Fills the privacy policy and the terms of use with a starting text in EN / RU / UZ.
 * It is a template, not legal advice: the company replaces it with its approved wording on the admin page "Правовые страницы".
 *
 * Safe to run again, like {@see HomePageSeeder}.
 */
class LegalPagesSeeder extends Seeder
{
    use SeedsSiteContent;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedSettings(['legal_page' => $this->legalPage()]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function legalPage(): array
    {
        return [
            'updated_at' => '2026-10-28',
            'privacy_title' => ['en' => 'Privacy policy', 'ru' => 'Политика конфиденциальности', 'uz' => 'Maxfiylik siyosati'],
            'privacy_content' => [
                'en' => <<<'HTML'
                    <p>This policy explains how EGS Group (“we”) collects and uses the personal data you share with us on this website.</p>
                    <h2>What data we collect</h2>
                    <p>When you send a quote request or a message, we receive the details you enter: your name, phone number, email address, company name, the route and the description of your cargo. We also store the language of the page and the IP address the form was sent from, to protect the forms from spam.</p>
                    <h2>Why we use it</h2>
                    <p>We use your data only to answer your request: to calculate the price of the shipment, to contact you and to arrange the transportation you order.</p>
                    <h2>Who can see it</h2>
                    <p>Your data is available to the EGS Group employees who handle your request. We share it with carriers and customs brokers only as far as it is needed to deliver your cargo, and we never sell it.</p>
                    <h2>How long we keep it</h2>
                    <p>We keep your requests for as long as it is needed to serve you and to meet our legal and accounting obligations.</p>
                    <h2>Your rights</h2>
                    <p>You can ask us what data we hold about you, correct it or ask us to delete it. Write to us using the contacts on the “Contacts” page.</p>
                    HTML,
                'ru' => <<<'HTML'
                    <p>Эта политика объясняет, как EGS Group («мы») собирает и использует персональные данные, которые вы оставляете на этом сайте.</p>
                    <h2>Какие данные мы собираем</h2>
                    <p>Когда вы отправляете заявку или сообщение, мы получаем указанные вами данные: имя, телефон, email, название компании, маршрут и описание груза. Также мы сохраняем язык страницы и IP-адрес, с которого отправлена форма, чтобы защищать формы от спама.</p>
                    <h2>Зачем мы их используем</h2>
                    <p>Мы используем ваши данные только для ответа на ваш запрос: чтобы рассчитать стоимость перевозки, связаться с вами и организовать заказанную перевозку.</p>
                    <h2>Кто их видит</h2>
                    <p>Ваши данные доступны сотрудникам EGS Group, которые обрабатывают заявку. Перевозчикам и таможенным брокерам мы передаём их только в объёме, необходимом для доставки груза, и никогда их не продаём.</p>
                    <h2>Сколько мы их храним</h2>
                    <p>Мы храним заявки столько, сколько нужно для работы с вами и для выполнения требований закона и бухгалтерского учёта.</p>
                    <h2>Ваши права</h2>
                    <p>Вы можете узнать, какие данные о вас у нас есть, исправить их или попросить удалить. Напишите нам по контактам со страницы «Контакты».</p>
                    HTML,
                'uz' => <<<'HTML'
                    <p>Ushbu siyosat EGS Group («biz») ushbu saytda qoldirgan shaxsiy maʼlumotlaringizni qanday yigʻishi va foydalanishini tushuntiradi.</p>
                    <h2>Qanday maʼlumotlarni yigʻamiz</h2>
                    <p>Ariza yoki xabar yuborganingizda biz siz kiritgan maʼlumotlarni olamiz: ismingiz, telefon raqamingiz, email manzilingiz, kompaniya nomi, yoʻnalish va yuk tavsifi. Shuningdek, formalarni spamdan himoya qilish uchun sahifa tili va forma yuborilgan IP-manzilni saqlaymiz.</p>
                    <h2>Ulardan nima uchun foydalanamiz</h2>
                    <p>Maʼlumotlaringizdan faqat soʻrovingizga javob berish uchun foydalanamiz: tashish narxini hisoblash, siz bilan bogʻlanish va buyurtma qilingan tashishni tashkil etish.</p>
                    <h2>Ularni kim koʻradi</h2>
                    <p>Maʼlumotlaringiz arizani koʻrib chiqadigan EGS Group xodimlariga ochiq. Tashuvchilar va bojxona brokerlariga ularni faqat yukni yetkazish uchun zarur hajmda beramiz va hech qachon sotmaymiz.</p>
                    <h2>Ularni qancha saqlaymiz</h2>
                    <p>Arizalarni siz bilan ishlash hamda qonun va buxgalteriya talablarini bajarish uchun zarur muddat davomida saqlaymiz.</p>
                    <h2>Sizning huquqlaringiz</h2>
                    <p>Siz haqingizda qanday maʼlumotlar borligini bilishingiz, ularni tuzatishingiz yoki oʻchirishni soʻrashingiz mumkin. «Kontaktlar» sahifasidagi manzillar orqali bizga yozing.</p>
                    HTML,
            ],
            'terms_title' => ['en' => 'Terms of use', 'ru' => 'Условия использования', 'uz' => 'Foydalanish shartlari'],
            'terms_content' => [
                'en' => <<<'HTML'
                    <p>These terms apply to the use of the EGS Group website. By using the website you accept them.</p>
                    <h2>Information on the website</h2>
                    <p>The descriptions of services, routes, transit times and prices on the website are for information only and are not a public offer. The final terms of a shipment are set in the contract or the confirmed quote.</p>
                    <h2>Requests</h2>
                    <p>Please provide accurate details in the forms. A request does not oblige you or us to conclude a contract; our manager will contact you to agree on the details.</p>
                    <h2>Intellectual property</h2>
                    <p>The texts, images, logos and design of the website belong to EGS Group or are used with permission. Do not copy them without our written consent.</p>
                    <h2>Liability</h2>
                    <p>We keep the website up to date, but we are not liable for losses caused by temporary unavailability of the website or by inaccuracies in its information.</p>
                    <h2>Changes</h2>
                    <p>We may update these terms. The date of the last update is shown at the top of the page.</p>
                    HTML,
                'ru' => <<<'HTML'
                    <p>Эти условия действуют при использовании сайта EGS Group. Пользуясь сайтом, вы их принимаете.</p>
                    <h2>Информация на сайте</h2>
                    <p>Описания услуг, маршрутов, сроков и цен на сайте носят справочный характер и не являются публичной офертой. Окончательные условия перевозки фиксируются в договоре или подтверждённом расчёте.</p>
                    <h2>Заявки</h2>
                    <p>Пожалуйста, указывайте в формах точные данные. Заявка не обязывает ни вас, ни нас заключить договор: менеджер свяжется с вами, чтобы согласовать детали.</p>
                    <h2>Интеллектуальная собственность</h2>
                    <p>Тексты, изображения, логотипы и дизайн сайта принадлежат EGS Group или используются с разрешения правообладателей. Не копируйте их без нашего письменного согласия.</p>
                    <h2>Ответственность</h2>
                    <p>Мы поддерживаем сайт в актуальном состоянии, но не отвечаем за убытки из-за временной недоступности сайта или неточностей в его информации.</p>
                    <h2>Изменения</h2>
                    <p>Мы можем обновлять эти условия. Дата последнего обновления указана в начале страницы.</p>
                    HTML,
                'uz' => <<<'HTML'
                    <p>Ushbu shartlar EGS Group saytidan foydalanishda amal qiladi. Saytdan foydalanib, siz ularni qabul qilasiz.</p>
                    <h2>Saytdagi maʼlumotlar</h2>
                    <p>Saytdagi xizmatlar, yoʻnalishlar, muddatlar va narxlar tavsifi maʼlumot uchun berilgan va ommaviy oferta hisoblanmaydi. Tashishning yakuniy shartlari shartnoma yoki tasdiqlangan hisob-kitobda belgilanadi.</p>
                    <h2>Arizalar</h2>
                    <p>Iltimos, formalarda aniq maʼlumotlarni koʻrsating. Ariza sizni ham, bizni ham shartnoma tuzishga majburlamaydi: menejer tafsilotlarni kelishish uchun siz bilan bogʻlanadi.</p>
                    <h2>Intellektual mulk</h2>
                    <p>Saytdagi matnlar, rasmlar, logotiplar va dizayn EGS Groupga tegishli yoki huquq egalarining ruxsati bilan foydalaniladi. Ularni yozma roziligimizsiz nusxalamang.</p>
                    <h2>Javobgarlik</h2>
                    <p>Biz saytni dolzarb holatda saqlaymiz, ammo saytning vaqtincha ishlamasligi yoki undagi maʼlumotlarning noaniqligi tufayli yetkazilgan zarar uchun javobgar emasmiz.</p>
                    <h2>Oʻzgarishlar</h2>
                    <p>Biz ushbu shartlarni yangilashimiz mumkin. Oxirgi yangilanish sanasi sahifa boshida koʻrsatilgan.</p>
                    HTML,
            ],
        ];
    }
}
