<?php

$controller = file_get_contents(__DIR__ . '/../upload/admin/controller/tool/sql_profiler.php');

$required_markers = array(
	'### Формат диагностического ответа',
	'Подтверждено логом',
	'Вероятная причина',
	'Следующая проверка',
	'Уровень уверенности',
	'Не выдавай гипотезу за подтверждённый факт'
);

foreach ($required_markers as $marker) {
	if (strpos($controller, $marker) === false) {
		echo "Missing AI diagnostic marker: {$marker}\n";
		exit(1);
	}
}

echo "AI diagnostic prompt contract passed successfully!\n";
