@use('App\Support\Countries')
@use('App\Support\Localization')

{{--
    The promo page about multimodal transport (resources/js/multimodal): six sections, one box. The scroll moves the box from
    a crane to a truck, through an open view of it, to a wagon and a plane, up to the single contract. It is a page of its
    own, without the header and the footer of the website, in Russian and laid out for a desktop of 1512 px (it scales with
    the width of the window).

    Under the texts lie three layers, from the back: the colour of the room, the big word of the section and the transparent
    canvas of the 3D scene. The words are drawn by the script (lettering.js) into the `data-word` holders; the real headings
    are the hidden texts next to them.
--}}
@php
    $quoteUrl = Localization::route('quote');
    $phone = $contacts['phone'] ?? null;
    $email = $contacts['sales_email'] ?? $contacts['email'] ?? null;
    $countries = Countries::options();
@endphp

<!DOCTYPE html>
<html lang="ru">
    <head>
        <meta charset="utf-8">
        {{-- A desktop page: phones and tablets show the same layout, scaled down. --}}
        <meta name="viewport" content="width=1512">

        <title>Меняется всё, кроме груза — мультимодальные перевозки EGS Group</title>
        <meta name="description" content="Фура, контейнер, вагон и самолёт в одном маршруте. Один договор, один менеджер и одна цена. Расчёт за 2 рабочих часа.">
        <link rel="canonical" href="{{ route('multimodal') }}">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="EGS Group">
        <meta property="og:title" content="Меняется всё, кроме груза">
        <meta property="og:description" content="Мультимодальные перевозки EGS Group: один договор на весь маршрут.">
        <meta property="og:url" content="{{ route('multimodal') }}">
        <meta property="og:image" content="{{ asset('multimodal/rail.webp') }}">
        <meta property="og:locale" content="ru_RU">
        <meta name="theme-color" content="#1f4fd1">

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">

        @fonts

        @vite(['resources/css/multimodal.css', 'resources/js/multimodal/index.js'])
    </head>
    <body data-tone="light" data-assets="{{ asset('multimodal') }}">
        <script>document.documentElement.classList.add('js');</script>

        {{-- The scale: while the models load, the box takes on its load, from its own weight to the greatest one allowed. --}}
        <div class="scale" data-scale role="status" aria-label="Загружаем страницу">
            <p class="scale-label">Масса брутто, кг</p>
            <div class="scale-figure" data-scale-figure aria-hidden="true"></div>
            <p class="scale-note">Загружаем контейнер</p>
        </div>

        <div class="rooms" aria-hidden="true">
            <div class="room room-blue" data-room="blue"></div>
            <div class="room room-steppe" data-room="steppe"></div>
            <div class="room room-white" data-room="white"></div>
            <div class="room room-rust" data-room="rust"></div>
            <div class="room room-dusk" data-room="dusk"></div>
            <div class="room room-paper" data-room="paper"></div>
        </div>

        <canvas class="stage" data-stage aria-hidden="true"></canvas>
        <div class="veil" data-veil aria-hidden="true"></div>

        <header class="top">
            <a href="{{ Localization::route('home') }}" class="top-logo" aria-label="EGS Group, на главную сайта">
                <x-icons.logo />
            </a>
            <nav class="top-route" aria-label="Маршрут">
                @foreach (['fura' => 'Фура', 'konteyner' => 'Контейнер', 'vagon' => 'Вагон', 'samolet' => 'Самолёт', 'dogovor' => 'Договор'] as $id => $label)
                    <a href="#{{ $id }}" data-stop="{{ $id }}"><span>{{ $label }}</span><i data-fill></i></a>
                @endforeach
            </nav>
            <a href="{{ $quoteUrl }}?service=multimodal-logistics" class="top-quote">Рассчитать перевозку</a>
        </header>

        {{-- The crane at the edge of the window is the scrollbar: its box hangs as far down as the page is read and can be pulled. --}}
        <div class="hoist" data-hoist aria-hidden="true">
            <div class="hoist-cable" data-hoist-cable></div>
            <div class="hoist-box" data-hoist-box></div>
        </div>

        <main data-route>
            <section class="leg" id="start" data-leg="start">
                <h1 class="word word-hero">
                    <span class="hidden-text">Меняется всё, кроме груза</span>
                    <span class="word-wall" data-hero-word>
                        <span class="word-line" data-word="МЕНЯЕТСЯ ВСЁ," data-height="182"></span>
                        <span class="word-line" data-word="КРОМЕ ГРУЗА" data-height="182"></span>
                    </span>
                </h1>
                <div class="copy copy-hero" data-cue="-1 0.1">
                    <p class="copy-hero-way" data-lines>Фура везёт контейнер <span class="whole">на терминал.</span> Поезд берёт дальнее плечо. Самолёт закрывает срочный участок.</p>
                    <div class="copy-hero-deal">
                        <p data-lines>Один договор, один менеджер и одна цена <span class="whole">на весь маршрут.</span></p>
                        <a href="{{ $quoteUrl }}?service=multimodal-logistics" class="button" data-rise>Рассчитать перевозку</a>
                    </div>
                </div>
            </section>

            <section class="leg" id="fura" data-leg="fura">
                <h2 class="word" data-word-cue="1.36 1.7 2.2 2.46">
                    <span class="hidden-text">Фура</span>
                    <span class="word-line" data-word="ФУРА" data-height="250"></span>
                </h2>
                <dl class="copy facts facts-road" data-cue="1.62 2.2">
                    <div class="fact" data-rise>
                        <dt>Высота автопоезда с контейнером High Cube на низком шасси</dt>
                        <dd><span data-figure="4"></span> <small>м</small></dd>
                    </div>
                    <div class="fact" data-rise>
                        <dt>Один контейнер на шасси или два по 20 футов</dt>
                        <dd><span data-figure="40"></span> <small>футов</small></dd>
                    </div>
                    <div class="fact" data-rise>
                        <dt>Поворот замка, который держит угол контейнера. Замков четыре</dt>
                        <dd><span data-figure="90"></span> <small>градусов</small></dd>
                    </div>
                </dl>
                <div class="copy copy-cab" data-cue="2.74 3.27">
                    <h3 class="lead" data-lines>Забирает груз<br>у ворот склада</h3>
                    <p class="text" data-lines>Тягач подаёт контейнер под загрузку и отвозит его <span class="whole">на терминал.</span> Там кран открывает четыре замка <span class="whole">на шасси,</span> <span class="whole">и начинается</span> первый перегруз.</p>
                    <button type="button" class="horn" data-horn data-rise>
                        <span>Посигналить</span>
                    </button>
                </div>
            </section>

            <section class="leg" id="konteyner" data-leg="konteyner">
                <h2 class="word word-blue" data-word-cue="4.16 4.6 5.7 5.96">
                    <span class="hidden-text">Контейнер</span>
                    <span class="word-line" data-word="КОНТЕЙНЕР" data-height="236"></span>
                </h2>
                <div class="copy copy-box" data-cue="4.86 5.7">
                    <h3 class="lead" data-lines>Одна коробка<br>на весь маршрут</h3>
                    <p class="text" data-lines>Габариты и угловые фитинги у контейнеров стандартные. Поэтому одну и ту же коробку берут кран, шасси и платформа.</p>
                </div>
                <dl class="copy facts facts-box" data-cue="4.96 5.7">
                    <div class="fact" data-rise>
                        <dt>Внутренний объём</dt>
                        <dd><span data-figure="76"></span> <small>м³</small></dd>
                    </div>
                    <div class="fact" data-rise>
                        <dt>Предельная загрузка</dt>
                        <dd><span data-figure="28,6"></span> <small>т</small></dd>
                    </div>
                </dl>
                <div class="grip" data-grip aria-hidden="true"></div>
                <div class="dims" data-dims aria-hidden="true">
                    <span data-dim="0 0.02 4.92 26 24">12&nbsp;192&nbsp;мм</span>
                    <span data-dim="7.1 0.02 0 80 14">2&nbsp;438&nbsp;мм</span>
                    <span data-dim="8.6 1.45 -1.22 58 0">2&nbsp;896&nbsp;мм</span>
                </div>
                <p class="copy hint" data-cue="5 5.62"><span data-rise>Потяните контейнер, он повернётся</span></p>
            </section>

            <section class="leg" id="vagon" data-leg="vagon">
                <figure class="copy caption" data-cue="6.68 7.5" role="img" aria-label="Вечерний терминал: козловой кран опускает синий контейнер EGS на платформу поезда, рядом стоит тягач">
                    <figcaption>
                        <h3 class="lead" data-lines>Перегруз:<br>фура → вагон</h3>
                        <p class="text" data-lines>Кран снимает контейнер с шасси и ставит на платформу. Двери никто не открывает, пломба остаётся целой.</p>
                    </figcaption>
                </figure>
                <h2 class="word word-low" data-word-cue="8.3 8.62 9.02 9.24">
                    <span class="hidden-text">Вагон</span>
                    <span class="word-line" data-word="ВАГОН" data-height="230"></span>
                </h2>
                <div class="copy copy-train" data-cue="8.56 9.06">
                    <h3 class="lead" data-lines>Берёт<br>дальнее плечо</h3>
                    <dl class="facts">
                        <div class="fact" data-rise>
                            <dt>Грузоподъёмность платформы <span class="whole">13-470</span></dt>
                            <dd><span data-figure="60"></span> <small>т</small></dd>
                        </div>
                        <div class="fact" data-rise>
                            <dt>Её длина по осям автосцепок</dt>
                            <dd><span data-figure="19,6"></span> <small>м</small></dd>
                        </div>
                    </dl>
                </div>
                <div class="gauges" data-word-cue="10 10.3 10.56 10.77">
                    <p class="gauge"><span class="hidden-text">Колея 1435 мм, Китай</span><span class="word-line" data-word="1435" data-width="430" data-height="150"></span></p>
                    <p class="gauge"><span class="hidden-text">Колея 1520 мм, Казахстан и Узбекистан</span><span class="word-line" data-word="1520" data-width="452" data-height="150"></span></p>
                </div>
                <div class="copy copy-plan" data-cue="10.12 10.66">
                    <p class="plan-from" data-lines>Колея в Китае, мм</p>
                    <p class="plan-to" data-lines>Колея в Казахстане и Узбекистане, мм</p>
                    <p class="text plan-text" data-lines>На границе колея шире <span class="whole">на 85 мм.</span> Кран переставляет контейнер <span class="whole">на другой</span> поезд.</p>
                </div>
            </section>

            <section class="leg" id="samolet" data-leg="samolet">
                <figure class="copy caption caption-top" data-cue="11.2 11.71" role="img" aria-label="Ночной перрон: грузовой самолёт с поднятым носом, подъёмник подаёт в него паллеты, рядом открытый контейнер EGS">
                    <figcaption>
                        <h3 class="lead" data-lines>Перегруз:<br>контейнер → самолёт</h3>
                        <p class="text" data-lines>Контейнер High Cube выше носовой двери самолёта: <span class="whole">2,90 м</span> против <span class="whole">2,49 м.</span> Поэтому груз переставляют на авиапаллеты.</p>
                    </figcaption>
                </figure>
                <h2 class="word word-dusk" data-word-cue="12.26 12.66 13.24 13.5">
                    <span class="hidden-text">Самолёт</span>
                    <span class="word-line" data-word="САМОЛЁТ" data-height="250"></span>
                </h2>
                <div class="copy copy-plane" data-cue="12.6 13.24">
                    <div class="copy-plane-text">
                        <h3 class="lead" data-lines>Закрывает срочный участок</h3>
                        <p class="text" data-lines>Когда срок важнее цены, последний отрезок проходит по воздуху.</p>
                    </div>
                    <dl class="facts">
                        <div class="fact" data-rise>
                            <dt>паллет на главной палубе <span class="whole">Boeing 747-400F</span></dt>
                            <dd><span data-figure="30"></span></dd>
                        </div>
                        <div class="fact" data-rise>
                            <dt>Предельная длина груза через нос</dt>
                            <dd><span data-figure="12"></span> <small>м</small></dd>
                        </div>
                    </dl>
                </div>
            </section>

            <section class="leg" id="dogovor" data-leg="dogovor">
                <h2 class="word word-blue" data-word-cue="13.86 14.24">
                    <span class="hidden-text">Один договор</span>
                    <span class="word-line" data-word="ОДИН ДОГОВОР" data-height="190"></span>
                </h2>
                <div class="deal" data-deal>
                    <div class="deal-text" data-cue="14.2 99">
                        <p class="lead" data-lines>У фуры, поезда и самолёта свои накладные. Вы подписываете один договор и говорите <span class="whole">с одним менеджером</span>.</p>
                        <dl class="facts">
                            <div class="fact" data-rise>
                                <dt>рабочих часа на&nbsp;расчёт</dt>
                                <dd><span data-figure="2"></span></dd>
                            </div>
                            <div class="fact" data-rise>
                                <dt>дней в пути, срок зависит от&nbsp;маршрута</dt>
                                <dd><span data-figure="12"></span><b>–</b><span data-figure="45"></span></dd>
                            </div>
                        </dl>
                    </div>
                    <div class="papers">
                        <div class="paper paper-cmr" data-paper><b>CMR</b><span>Фура</span></div>
                        <div class="paper paper-smgs" data-paper><b>СМГС</b><span>Вагон</span></div>
                        <div class="paper paper-awb" data-paper><b>AWB</b><span>Самолёт</span></div>
                        <form class="paper contract" data-paper data-contract action="{{ $quoteUrl }}" method="get">
                            <input type="hidden" name="service" value="multimodal-logistics">
                            <p class="contract-title">Договор на весь маршрут</p>
                            {{-- The quote form fills itself in from the names of the countries. --}}
                            @foreach (['from' => 'Откуда', 'to' => 'Куда'] as $field => $label)
                                <label class="contract-row">
                                    <span>{{ $label }}</span>
                                    <select name="{{ $field }}" required>
                                        <option value="" disabled selected hidden>Выберите страну</option>
                                        @foreach ($countries as $country)
                                            <option>{{ $country }}</option>
                                        @endforeach
                                    </select>
                                </label>
                            @endforeach
                            <div class="contract-foot">
                                <button type="submit" class="button button-blue">Получить расчёт</button>
                                <div class="stamp" data-stamp aria-hidden="true"><x-icons.logo /></div>
                            </div>
                        </form>
                    </div>
                </div>
                <footer class="foot" data-foot>
                    <p>© {{ date('Y') }} EGS Group</p>
                    @if ($phone)
                        <a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}">{{ $phone }}</a>
                    @endif
                    @if ($email)
                        <a href="mailto:{{ $email }}">{{ $email }}</a>
                    @endif
                    <a href="{{ Localization::route('home') }}">Сайт EGS Group</a>
                </footer>
            </section>
        </main>
    </body>
</html>
