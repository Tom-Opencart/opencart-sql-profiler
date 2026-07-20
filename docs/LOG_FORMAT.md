# Спецификация формата JSONL

Файл лога `db_profiler.log` хранит данные в формате **JSON Lines (JSONL)**.
Каждая строка представляет собой самостоятельный, изолированный объект JSON, завершающийся символом переноса строки `\n`.

## Пример реальной строки лога:

```json
{"timestamp":"2026-07-20 16:40:12","uri":"/index.php?route=product/category&path=20","page_time":284.17,"db_time":93.44,"queries_count":38,"duration":47.21,"caller":"catalog/model/catalog/product.php → ModelCatalogProduct::getProducts","sql":"SELECT * FROM oc_product WHERE model = '[REDACTED]'"}
```

> *Примечание:* Ниже представлен тот же объект, отформатированный в несколько строк для удобства чтения. В реальном файле лога каждый объект занимает ровно одну строку.

```json
{
  "timestamp": "2026-07-20 16:40:12",
  "uri": "/index.php?route=product/category&path=20",
  "page_time": 284.17,
  "db_time": 93.44,
  "queries_count": 38,
  "duration": 47.21,
  "caller": "catalog/model/catalog/product.php → ModelCatalogProduct::getProducts",
  "sql": "SELECT * FROM oc_product WHERE model = '[REDACTED]'"
}
```

## Поля:

| Поле | Тип | Описание |
| :--- | :--- | :--- |
| `timestamp` | string | Дата и время формирования записи профайлера в конце обработки запроса (`__destruct()`). |
| `uri` | string | Значение `$_SERVER['REQUEST_URI']` страницы витрины или значение `"CLI / Cron"` при работе в консоли. |
| `page_time` | float | Приблизительное время обработки запроса от `REQUEST_TIME_FLOAT` до завершения работы профайлера (в мс). |
| `db_time` | float | Накопленное время всех SQL-запросов страницы в миллисекундах. |
| `queries_count` | int | Общее количество SQL-запросов, выполненных за страницу. |
| `duration` | float | Длительность данного конкретного медленного запроса в миллисекундах. |
| `caller` | string | Относительный путь к файлу вызова и класс::метод OpenCart (или `"N/A"` при глубоком стеке). |
| `sql` | string | SQL-запрос с маскированными строковыми литералами. |
