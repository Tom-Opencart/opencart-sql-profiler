<?php
// Heading
$_['heading_title']         = 'Профилировщик SQL-запросов';

// Text
$_['text_success']          = 'Успех: Журнал профилирования SQL успешно очищен!';
$_['text_list']             = 'Лог медленных SQL-запросов';
$_['text_empty']            = 'Записей не найдено. Медленные SQL-запросы отсутствуют.';
$_['text_confirm']          = 'Вы действительно хотите очистить файл профилирования?';
$_['text_filter_all']       = 'Все зафиксированные запросы';
$_['text_filter_critical']  = 'Критические (> 100 мс)';
$_['text_export_full']      = 'Скачать полный лог';
$_['text_export_critical']  = 'Скачать критические запросы';
$_['text_export_ai']        = 'Скачать отчёт для AI (Промпт)';
$_['text_view_mode']        = 'Режим просмотра:';
$_['text_sort_desc']        = 'По убыванию длительности SQL (Самые тяжёлые вверху)';
$_['text_sort_asc']         = 'По возрастанию длительности SQL';

$_['text_level_danger']     = 'Критический';
$_['text_level_warning']    = 'Тяжёлый';
$_['text_level_info']       = 'Умеренный';
$_['text_level_success']    = 'Лёгкий';

$_['text_legend_danger']    = '> 100 мс — Критический';
$_['text_legend_warning']   = '50–100 мс — Тяжёлый';
$_['text_legend_info']      = '20–50 мс — Умеренный';
$_['text_legend_success']   = '< 20 мс — Лёгкий';

$_['text_page_gen']         = 'Генерация';
$_['text_db_time']          = 'База';

// Column
$_['column_number']         = '№';
$_['column_duration']       = 'Длительность SQL';
$_['column_route']          = 'Маршрут / Страница';
$_['column_origin']         = 'Вызывающий метод';
$_['column_statement']      = 'Текст SQL-запроса';

// Entry
$_['entry_order']           = 'Сортировка:';

// Button
$_['button_export']         = 'Экспорт лога';
$_['button_purge']          = 'Очистить лог';

// Error
$_['error_permission']      = 'У вас нет прав для управления профилировщиком SQL-запросов!';
$_['error_oversize']        = 'Внимание: Файл %s достиг размера %s!';
