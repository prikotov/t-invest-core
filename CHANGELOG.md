# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Fixed
- CLI не запускался: контейнер DI регистрировал классы исключений как службы
  (`TInvestBrokerException` с аргументом `int|string`) и падал при компиляции — каталоги `*/Exception/*` исключены из автоподключения.
- `getAssetReports()`: запрос шёл с `assetUid`, API отвечает на него 404 — теперь UID инструмента.
- `TradingScheduleMapper`: время сессий `2026-12-04T06:10:00Z` (RFC3339 без долей секунды) не разбиралось, времена были пустыми.
- `GetLastPrices`: инструмент без сделок приходит без `price` — ответ падал с «Price required»; теперь `price` = null (`LastPriceDto`, `LastPriceViewDto`).
- `GetDividends`: запрос уходил с полем `figi` и датой «Y-m-d» — шлюз отвечал 400 (code 3). Теперь `instrumentId` (FIGI или UID) и даты RFC3339.

### Changed
- Разрешение тикера строгое: без точного совпадения `getInstrumentUidByTicker()` возвращает `null`,
  а не первый инструмент из поиска. Выбор среди одноимённых — основная площадка, затем доступность через API (`InstrumentRanker`).
- `instruments:search` ранжирует результаты (точный тикер/ISIN → начало тикера → вхождение в имя) и выводит колонку `Match`.

### Added
- `InstrumentRanker`: ранжирование FindInstrument, выбор основной площадки, поиск по ISIN.
- `InstrumentsService::searchCandidates()`, `getBondCoupons()`, `getConsensus()`; команды `events:coupons`, `instruments:consensus`.
- `InstrumentShortDto`: FIGI, ISIN, название, лот, валюта, assetUid, флаг квалифицированного инвестора.
- `FindInstrumentRequestDto`: `instrumentKind`, `apiTradeAvailableFlag`.
- `TradingDayDto`: аукционы открытия/закрытия и премаркет.
- `PositionSecurityDto`: тикер и площадка; `PortfolioDto`: `dailyYield`, `dailyYieldRelative`; `GetOrderBookResponseDto`: `closePrice`, `closePriceTs`, `orderbookTs`.

## [1.0.0] - 2026-03-03

### Added
- Initial release
- Main command implementation
- Symfony Console integration
