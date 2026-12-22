<?
include("header.inc.php");
$activ = "style-m__navListItem__title--active___1Q3Fd";
?>

<style>
    .dealers-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
        padding: 20px;
        max-width: 560px;
        margin: 0;
    }

    .dealer-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 14px 18px;
        background: linear-gradient(135deg, #ffffff 0%, #f4f7fb 100%);
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        text-decoration: none;
        color: #1e293b;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        font-size: 15px;
        font-weight: 500;
        transition: all 0.2s ease;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        position: relative;
        overflow: hidden;
    }

    .dealer-card::before {
        content: "";
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 3px;
        background: linear-gradient(180deg, #3b82f6, #6366f1);
        opacity: 0;
        transition: opacity 0.2s ease;
    }

    .dealer-card:hover {
        transform: translateX(3px);
        border-color: #cbd5e1;
        box-shadow: 0 6px 16px rgba(15, 23, 42, 0.10);
        color: #0f172a;
    }

    .dealer-card:hover::before {
        opacity: 1;
    }

    .dealer-card:active {
        transform: translateX(0);
    }

    .dealer-card .dealer-name {
        flex: 1;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        padding-right: 10px;
    }

    .dealer-card .dealer-arrow {
        flex-shrink: 0;
        width: 18px;
        height: 18px;
        color: #94a3b8;
        transition: all 0.2s ease;
    }

    .dealer-card:hover .dealer-arrow {
        color: #3b82f6;
        transform: translateX(3px);
    }

    @media (max-width: 600px) {
        .dealers-list {
            padding: 12px;
            gap: 8px;
        }
        .dealer-card {
            padding: 12px 14px;
            font-size: 14px;
        }
    }
</style>

<div class="style-m__tablePage___3oyAp">
<?
if ($_SESSION['user']['shop'] == 7777 OR $_SESSION['user']['rights'] == 771) {

    error_reporting(E_ERROR | E_PARSE);

    $dealers = [
        //'Айси Транс'                => 'https://r.pivland.ru/zakaz.php?diler=miratorg',
        'Алюр'                      => 'https://r.pivland.ru/zakaz.php?diler=alur',
        'Апрель'                    => 'https://r.pivland.ru/zakaz.php?diler=aprel',
        'Автотовары'                => 'https://r.pivland.ru/zakaz.php?diler=avto',
        'Аркадия'                => 'https://r.pivland.ru/zakaz.php?diler=arkadia',
        'Бровар Заявки'             => 'https://pivland.ru/zakaz.php?diler=brovar',
        'Бровар Буфер! Для коррекции' => 'https://r.pivland.ru/zakaz.php?diler=brovar',
        'Дакорт'                    => 'https://r.pivland.ru/zakaz.php?diler=dakort',
        'Дакорт ПИВО'               => 'https://r.pivland.ru/zakaz.php?diler=dakort_pivo',
        'Иморт, Бокалы, Авто'       => 'https://r.pivland.ru/zakaz.php?diler=import',
        'Инвестторг'                => 'https://r.pivland.ru/zakaz.php?diler=investtorg',
        'Камелот'                   => 'https://r.pivland.ru/zakaz.php?diler=kamelot',
        'Корона'                    => 'https://r.pivland.ru/zakaz.php?diler=korona',
        //'Крым Сыр Компани'          => 'https://r.pivland.ru/zakazK.php?diler=krymsir',
        'Крятченко'                 => 'https://r.pivland.ru/zakazK.php?diler=kryatchenko',
        'Куб'                       => 'https://r.pivland.ru/zakaz.php?diler=kyb',
        'Метро'                     => 'https://r.pivland.ru/zakaz.php?diler=metro',
        'Мусаев'                    => 'https://r.pivland.ru/zakaz.php?diler=mysaev',
        'Партнер'                   => 'https://r.pivland.ru/zakaz.php?diler=partner',
        'Пионер'                    => 'https://r.pivland.ru/zakaz.php?diler=pioner',
        'Руслана'                   => 'https://r.pivland.ru/zakaz.php?diler=ryslana',
        'Сапфир'                    => 'https://r.pivland.ru/zakaz.php?diler=sapfir',
        'Сатурн'                    => 'https://r.pivland.ru/zakaz.php?diler=satyrn',
        'Санталов'                  => 'https://r.pivland.ru/zakaz.php?diler=santalov',
        'Хадыженское'               => 'https://r.pivland.ru/zakaz.php?diler=hadyz',
        'Юг Опт'                    => 'https://r.pivland.ru/zakaz.php?diler=ug_opt',
        'Юг Сервис'                 => 'https://r.pivland.ru/zakaz.php?diler=ug_servis',
        //'Юг Трейд'                  => 'https://r.pivland.ru/zakaz.php?diler=ug_treid',
        'Феникс Юг'                 => 'https://r.pivland.ru/zakaz.php?diler=fenixug',
        'Си Плюс'                   => 'https://r.pivland.ru/zakaz.php?diler=siplus',
        'Баранов'                   => 'https://r.pivland.ru/zakaz.php?diler=baranov',
        'Онищенко'                  => 'https://r.pivland.ru/zakaz.php?diler=onishenko',
        //'Кундус'                    => 'https://r.pivland.ru/zakaz.php?diler=kyndys',
        'Федоров'                   => 'https://r.pivland.ru/zakaz.php?diler=fedorov',
        'Электронки'                => 'https://r.pivland.ru/zakaz.php?diler=mgo',
        'ЮТК'                       => 'https://r.pivland.ru/zakaz.php?diler=utk'
    ];

    // Сортировка массива по ключам (названиям дилеров)
    ksort($dealers);

    echo '<div class="dealers-list">';
    foreach ($dealers as $name => $url) {
        echo '<a href="' . $url . '" target="_blank" class="dealer-card">'
           . '<span class="dealer-name">' . $name . '</span>'
           . '<svg class="dealer-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">'
           . '<polyline points="9 18 15 12 9 6"></polyline>'
           . '</svg>'
           . '</a>' . "\n";
    }
    echo '</div>';
}
?>
</div>

</div></body></html>