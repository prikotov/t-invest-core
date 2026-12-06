# Инструкции для AI-агента

## Описание

CLI утилита для работы с T-Invest API (Т-Инвестиции).

## Технологии

- PHP 8.4+
- Symfony Console, DependencyInjection
- Guzzle HTTP Client
- Monolog

## Структура

```
├── bin/t-invest                 # CLI entry point
├── config/
│   ├── container.php
│   └── services.yaml
├── src/
│   ├── Command/
│   ├── Service/Portfolio/
│   └── Component/TInvest/
│       ├── Shared/
│       ├── UsersService/
│       ├── OperationsService/
│       ├── InstrumentsService/
│       └── OrdersService/
└── tests/
```

## Команды

```bash
./bin/t-invest portfolio:show
./bin/t-invest market:prices SBER GAZP
./bin/t-invest market:candles --ticker SBER
./bin/t-invest market:orderbook --ticker SBER
./bin/t-invest instruments:search SBER
./bin/t-invest instruments:fundamentals SBER
./bin/t-invest operations:history
./bin/t-invest events:dividends --ticker SBER
./bin/t-invest events:bonds --ticker SU26238RMFS
./bin/t-invest events:reports --ticker SBER
./bin/t-invest events:coupons --ticker SU26238RMFS
./bin/t-invest instruments:consensus SBER
```

## Ловушки API (проверено живьём, 2026-12)

- **Один тикер — несколько инструментов.** FindInstrument отдаёт до ~100 строк без сортировки (SBER — семь UID). Выбор — `InstrumentRanker`: основная площадка, при равенстве доступная для торговли через API. Без точного совпадения тикера — `null`, чужой инструмент не подставляется.
- **GetAssetReports ждёт UID или FIGI инструмента.** С `assetUid` шлюз отвечает 404.
- **GetConsensusForecasts** — весь список одним ответом (~2350 активов), покрытие неполное: отсутствующего актива в списке нет.
- **TradingSchedules** — время в RFC3339 без долей секунды (`2026-12-04T06:10:00Z`).
- Классы исключений не должны попадать в контейнер: каталоги `*/Exception/*` исключены в `services.yaml`, иначе автоподключение падает на конструкторе с `int|string`.
- CLI пишет кэш резолвера и лог в `var/` каталога запуска (`getcwd()`), не каталога пакета.

## Форматы вывода

Все команды поддерживают `--format`:
- `md` (по умолчанию) - Markdown таблица
- `json` - JSON массив объектов
- `csv` - CSV с заголовком
- `text` - ASCII-таблица

```bash
./bin/t-invest portfolio:show              # md
./bin/t-invest portfolio:show --format csv
```

## Архитектура

1. **Command** - форматирование вывода
2. **Service** - бизнес-логика
3. **Component** - API вызовы, DTO

## API-компоненты

Каждый сервис:
- `*ServiceComponentInterface.php`
- `*ServiceComponent.php`
- `Dto/`, `Mapper/`, `Enum/`

## Разработка

```bash
composer cs-check && composer stan && composer psalm && composer test
```

## Стиль кода

- `declare(strict_types=1);`
- readonly-свойства в DTO
- Без комментариев

## API Reference

https://russianinvestments.github.io/investAPI/swagger-ui/openapi.yaml
