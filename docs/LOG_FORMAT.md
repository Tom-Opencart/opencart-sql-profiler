# Спецификация формата JSONL

Файл лога `db_profiler.log` хранит данные в формате **JSON Lines (JSONL)**.
Каждая строка представляет собой самостоятельный, изолированный объект JSON, завершающийся символом переноса строки `\n`.

## Структура объекта:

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
| `timestamp` | string | Дата и время сервера в формате `YYYY-MM-DD HH:MM:SS`. |
| `uri` | string | Значение `$_SERVER['REQUEST_URI']` страницы витрины. |
| `page_time` | float | Общее время обработки HTTP-запроса в мс (`REQUEST_TIME_FLOAT`). |
| `db_time` | float | Накопленное время всех SQL-запросов страницы в мс. |
| `queries_count` | int | Общее количество SQL-запросов, выполненных за страницу. |
| `duration` | float | Длительность данного конкретного запроса в мс. |
| `caller` | string | Относительный путь к файлу вызова и класс::метод OpenCart. |
| `sql` | string | SQL-запрос с замаскированными строковыми литералами. |
