# T-Invest CLI

CLI утилита для работы с T-Invest API (Т-Инвестиции).

## Установка

```bash
composer require prikotov/t-invest-core:@dev
```

## Конфигурация

Создайте `.env.local`:

```env
TINVEST_TOKEN=your_token
TINVEST_ACCOUNT_ID=your_account_id
```

`TINVEST_TOKEN` обязателен, `TINVEST_ACCOUNT_ID` нужен командам счёта (портфель, операции).
Необязательные: `TINVEST_BASE_URL` (по умолчанию `https://invest-public-api.tbank.ru/rest`),
`LOG_LEVEL`. Ключ читается из переменной окружения либо из `.env` / `.env.local`
в каталоге запуска. Токен только для чтения: для чтения достаточно сценариев без права торговли.

## Использование

```bash
./vendor/bin/t-invest portfolio:show --format=json
./vendor/bin/t-invest instruments:search Сбербанк --format=json
./vendor/bin/t-invest --help
```

## Команды

| Команда | Метод API | Что даёт |
|---------|-----------|----------|
| `accounts:list` | GetAccounts | Счета пользователя |
| `portfolio:show` | GetPortfolio | Портфель, фильтр по тикеру |
| `operations:history` | GetOperations | Операции за период |
| `instruments:search` | FindInstrument | Поиск с ранжированием: точный тикер/ISIN → начало тикера → вхождение в имя |
| `instruments:consensus <тикер>` | GetConsensusForecasts | Консенсус аналитиков: buy/hold/sell, целевые цены |
| `instruments:fundamentals` | GetAssetFundamentals | Фундаментальные показатели по тикерам |
| `instruments:schedule` | TradingSchedules | Торговый календарь биржи |
| `events:dividends` | GetDividends | Дивиденды |
| `events:reports` | GetAssetReports | Календарь отчётности |
| `events:bonds` | GetBondEvents | События облигации (оферта, погашение, купоны) |
| `events:coupons` | GetBondCoupons | Купоны: дата, номер, фиксация, выплата |
| `market:candles` | GetCandles | Свечи |
| `market:prices` | GetLastPrices | Последние цены |
| `market:orderbook` | GetOrderBook | Стакан |

Вывод: `--format=table|json|csv|md`. Каждая команда — POST к REST-шлюзу gRPC
(`…/rest/tinkoff.public.invest.api.contract.v1.<Service>/<Method>`); заказы и
переводы в CLI не вынесены — библиотека их не торгует, классы OrdersService в ядре есть.

## Особенности API и правила разрешения тикеров

- **Один тикер — несколько инструментов.** FindInstrument отдаёт до ~100 строк без сортировки;
  у SBER семь UID под разными площадками. `InstrumentRanker` выбирает основную площадку
  (`TQBR`, `TQCB`, `TQTF`, `TQTD`, `FQBR`, `TQOB`, `TQTF`), при равенстве — доступную для торговли через API.
- **Без точного совпадения — null.** Раньше `getInstrumentUidByTicker()` подставлял первый
  попавшийся инструмент из поиска; теперь чужая бумага не подставляется.
- **GetAssetReports ждёт UID или FIGI инструмента**, не `assetUid` — с `assetUid` шлюз отвечает 404.
- **GetConsensusForecasts** отдаёт весь список (~2350 активов) одним ответом, без пагинации;
  покрытие неполное — отсутствующего актива в списке нет, это не ошибка.
- **TradingSchedules** отдаёт время в RFC3339 без долей секунды (`2026-12-04T06:10:00Z`);
  парсер раньше не понимал этот формат и отдавал пустые времена сессий.

## Разработка

```bash
composer install
composer test
composer cs-check
composer stan
composer psalm
```

## API Reference

OpenAPI: https://russianinvestments.github.io/investAPI/swagger-ui/openapi.yaml

## Лицензия

MIT
