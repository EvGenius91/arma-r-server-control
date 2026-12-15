# server-control Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Команда `vendor/bin/laminas server-control:run` за один проход забирает с бэкенда команду `Start`, дожидается исчезновения exe, запускает bat и отчитывается.

**Architecture:** Проход — `RunPass`. Сеть, процессы Windows и файлы состояния спрятаны за интерфейсами, в тестах их подменяют. Команда Laminas CLI только вызывает `RunPass::run()` и возвращает его код.

**Tech Stack:** Mezzio 3.29, Laminas CLI, PHP 8.3, PHPUnit 11, curl из стандартного PHP.

**Spec:** `docs/superpowers/specs/2026-12-15-server-control-design.md`

## Global Constraints

- Команда консоли ровно `server-control:run`.
- JSON-RPC: `POST {backend_base_url}/api/v1/endpoint`, методы `serverControl@getPendingStart` и `serverControl@reportStart`, без авторизации. Таймаут HTTP 10 секунд. `status` ответа только `Ok` или `Fail`.
- В этот метод попадают только команды control. Клиент исполняет тип `Start`. Иной тип — отчёт `failed` / `unknown_command`, процессы не трогать.
- Повторный `getPendingStart` уже забранную команду не возвращает. Пока есть `data/pending-start.json`, опроса нет.
- Блокировка `data/poll.lock` (`flock`, non-blocking). Не взялась — выход 0, опроса нет. Держать до конца прохода, включая ожидание.
- Фазы файла состояния: `waiting`, `launching`, `reporting`. `launching` записывать до вызова запуска и только когда exe уже нет.
- `taskkill /F /IM {exe_name}` только по имени образа из конфига. Старт: `cmd.exe /c start "" /D "{каталог}" "{bat}"`, PHP не ждёт bat. Успех старта — код выхода 0.
- `wait_timeout_seconds` по умолчанию 180. Каждый заход в `waiting`, в том числе продолжение после обрыва, засекает таймаут заново.
- Выход 0: команды не было, отчёт `started` доставлен, блокировка занята. Выход 1: сеть, ответ не разобран, `Fail`, отчёт не доставлен, либо доставлен неуспешный итог (файл тогда удалён).
- Лог `data/server-control.log`: время ISO-8601, uid или `-`, событие `poll-empty`, `waiting`, `taskkill`, `start`, `report`, `network-error`.
- `data/` не коммитить. `config/autoload/server-control.local.php` не коммитить, рядом лежит `.dist`.
- Новый HTTP-фреймворк не добавлять. Клиент — curl.
- Таймер «каждые 3 часа» и игровая очередь в эту программу не входят.

## File Structure

- `src/App/ServerControl/Settings.php` — значения конфига.
- `src/App/ServerControl/SettingsFactory.php` — собирает `Settings` из `config['server-control']`.
- `src/App/ServerControl/Process/BatStartLine.php` — строка запуска bat, каталог считается и по `\`, и по `/`.
- `src/App/ServerControl/Process/ProcessGateway.php` — `isRunning`, `kill`, `startBat`.
- `src/App/ServerControl/Process/WindowsProcessGateway.php` — `tasklist` / `taskkill` / `BatStartLine`.
- `src/App/ServerControl/Backend/PendingCommand.php`, `StartReport.php`, `BackendException.php`, `BackendClient.php`, `HttpTransport.php`, `JsonRpcBackendClient.php`, `CurlHttpTransport.php`.
- `src/App/ServerControl/State/Phase.php`, `PendingStart.php`, `StateStore.php`, `FileStateStore.php`.
- `src/App/ServerControl/RunLock.php`, `FileRunLock.php`.
- `src/App/ServerControl/RunLogger.php`, `FileRunLogger.php`.
- `src/App/ServerControl/Clock.php`, `Sleeper.php`, `SystemClock.php`.
- `src/App/ServerControl/RunPass.php` — один проход.
- `src/App/ServerControl/RunCommand.php`, `RunCommandFactory.php` — сборка зависимостей и код выхода.
- `config/autoload/server-control.global.php` — дефолт таймаута 180 и пустые строки.
- `config/autoload/server-control.local.php.dist` — образец для машины с игрой.
- `src/App/ConfigProvider.php` — регистрация команды и фабрик.
- Тесты в `test/AppTest/ServerControl/`.

## Review Focus

- Тело JSON-RPC с ключом `error` и без `result` — это сбой доставки: выход 1, `pending-start.json` не создавать. Тест `JsonRpcBackendClientTest::testErrorObjectThrows` и `RunPassTest::testPollTransportFailureWritesNoState`.
- `result.status = Fail` на опросе — то же самое, команду не забирать. Тест `JsonRpcBackendClientTest::testFailStatusThrows` и тот же проход через исключение.
- Отчёт вернулся HTTP 200, но `status = Fail` — файл состояния остаётся, выход 1. Тест `RunPassTest::testRejectedReportKeepsState`.
- Путь bat с пробелами и обратными слэшами — в команде `start` каталог и файл в двойных кавычках. Тест `BatStartLineTest::testQuotesWindowsPathWithSpaces`.
- Продолжение фазы `waiting` не помнит, сколько уже ждали: при таймауте 0 живой exe убивается сразу, без `sleep`. Тест `RunPassTest::testResumedWaitingUsesAFreshTimeout`.

## Task 1: Skeleton commit and config

**Files:**
- Commit: уже лежащий каркас Mezzio (всё, кроме `vendor/` и `data/`)
- Create: `config/autoload/server-control.global.php`
- Create: `config/autoload/server-control.local.php.dist`
- Create: `src/App/ServerControl/Settings.php`
- Create: `src/App/ServerControl/SettingsFactory.php`
- Create: `src/App/ServerControl/Process/BatStartLine.php`
- Test: `test/AppTest/ServerControl/SettingsFactoryTest.php`
- Test: `test/AppTest/ServerControl/Process/BatStartLineTest.php`

**Interfaces:**
- Produces: `App\ServerControl\Settings` с публичными `backendBaseUrl`, `batPath`, `exeName`, `waitTimeoutSeconds`. `SettingsFactory::__invoke(array $config): Settings` читает ключ `server-control`. `BatStartLine::command(string $batPath): string`.

- [ ] **Step 1: Закоммитить уже развёрнутый каркас отдельным коммитом**

`vendor/` и `data/` не добавлять. Сообщение: каркас Mezzio без поведения server-control.

- [ ] **Step 2: Write the failing tests**

`SettingsFactoryTest::testReadsServerControlKey` — из массива с `backend_base_url = http://127.0.0.1:8098`, `bat_path`, `exe_name = Game.exe`, `wait_timeout_seconds = 15` фабрика возвращает те же значения в `Settings`.

`SettingsFactoryTest::testDefaultsTimeoutWhenMissing` — без ключа таймаута `waitTimeoutSeconds` равен 180.

`BatStartLineTest::testQuotesWindowsPathWithSpaces`:

```php
self::assertSame(
    'cmd.exe /c start "" /D "C:\Games\My Server" "C:\Games\My Server\start.bat"',
    BatStartLine::command('C:\Games\My Server\start.bat'),
);
```

- [ ] **Step 3: Run the tests and see them fail**

Run: `vendor/bin/phpunit test/AppTest/ServerControl --do-not-cache-result`

Expected: FAIL, классов нет.

- [ ] **Step 4: Implement**

`server-control.global.php` возвращает `server-control` с пустыми `backend_base_url`, `bat_path`, `exe_name` и `wait_timeout_seconds` 180. `.dist` повторяет ключи с комментарием, что это локальный файл машины и в git не входит.

`BatStartLine` режет путь по последнему `\` или `/`, каталог и файл оборачивает в двойные кавычки, внутренние `"` экранирует как `\"`. Не использовать `dirname` и `escapeshellarg`: на Linux они не понимают Windows-пути.

- [ ] **Step 5: Run the tests and see them pass**

Run: `vendor/bin/phpunit test/AppTest/ServerControl --do-not-cache-result`

Expected: PASS

- [ ] **Step 6: Commit**

```bash
git add config/autoload/server-control.global.php config/autoload/server-control.local.php.dist src/App/ServerControl test/AppTest/ServerControl
git commit -m "$(cat <<'EOF'
Добавить конфиг server-control и строку запуска bat.

EOF
)"
```

## Task 2: JSON-RPC client

**Files:**
- Create: `src/App/ServerControl/Backend/PendingCommand.php`
- Create: `src/App/ServerControl/Backend/StartReport.php`
- Create: `src/App/ServerControl/Backend/BackendException.php`
- Create: `src/App/ServerControl/Backend/BackendClient.php`
- Create: `src/App/ServerControl/Backend/HttpTransport.php`
- Create: `src/App/ServerControl/Backend/JsonRpcBackendClient.php`
- Test: `test/AppTest/ServerControl/Backend/JsonRpcBackendClientTest.php`

**Interfaces:**
- Consumes: ничего из Task 1.
- Produces:
  - `PendingCommand(string $uid, string $type)`
  - `StartReport(string $uid, string $status, ?string $failReason)`
  - `BackendClient::getPendingStart(): ?PendingCommand` и `reportStart(StartReport $report): void`, оба бросают `BackendException`
  - `HttpTransport::post(string $url, string $body, int $timeoutSeconds): array{status:int, body:string}`, транспортная ошибка — тоже `BackendException`
  - `JsonRpcBackendClient::__construct(HttpTransport $transport, string $url)` шлёт таймаут 10

- [ ] **Step 1: Write the failing tests**

Фейковый транспорт сохраняет последнее тело и возвращает заранее заданные status и body.

- `testEmptyCommand`: `result` = `{"status":"Ok","failReason":null,"command":null}` → `getPendingStart()` возвращает `null`. Тело запроса содержит `"method":"serverControl@getPendingStart"`. Транспорту ушёл таймаут `10`.
- `testStartCommand`: `command` = `{"uid":"u1","type":"Start"}` → `PendingCommand` с этими полями.
- `testErrorObjectThrows`: тело `{"jsonrpc":"2.0","id":1,"error":{"code":-32000,"message":"x"}}` → `BackendException`.
- `testFailStatusThrows`: `result.status` = `Fail` → `BackendException`.
- `testHttpErrorThrows`: HTTP 500 → `BackendException`.
- `testReportPostsOutcome`: `reportStart(new StartReport('u1','failed','bat_not_found'))` шлёт метод `serverControl@reportStart` и params с этими тремя полями. Ответ `{"status":"Ok","failReason":null}` не бросает.
- `testReportFailThrows`: ответ `status Fail` → `BackendException`.
- Успешный опрос и отчёт уходят на URL, переданный в конструктор, без добавочного пути: конструктор уже получает `{base}/api/v1/endpoint`.

- [ ] **Step 2: Run the tests and see them fail**

Run: `vendor/bin/phpunit test/AppTest/ServerControl/Backend/JsonRpcBackendClientTest.php --do-not-cache-result`

Expected: FAIL

- [ ] **Step 3: Implement `JsonRpcBackendClient`**

`id` запроса всегда `1`. Разбирать только `result`. Ключ `error`, HTTP вне 2xx, отсутствие `result`, `status !== "Ok"`, команда не `null` и без строковых `uid`/`type` — `BackendException`. `command: null` при `Ok` — `null`.

- [ ] **Step 4: Run the tests and see them pass**

Expected: PASS

- [ ] **Step 5: Commit**

```bash
git commit -m "$(cat <<'EOF'
Добавить JSON-RPC клиент очереди server-control.

EOF
)"
```

## Task 3: Lock, state file, log

**Files:**
- Create: `src/App/ServerControl/State/Phase.php`
- Create: `src/App/ServerControl/State/PendingStart.php`
- Create: `src/App/ServerControl/State/StateStore.php`
- Create: `src/App/ServerControl/State/FileStateStore.php`
- Create: `src/App/ServerControl/RunLock.php`
- Create: `src/App/ServerControl/FileRunLock.php`
- Create: `src/App/ServerControl/RunLogger.php`
- Create: `src/App/ServerControl/FileRunLogger.php`
- Test: `test/AppTest/ServerControl/State/FileStateStoreTest.php`
- Test: `test/AppTest/ServerControl/FileRunLockTest.php`
- Test: `test/AppTest/ServerControl/FileRunLoggerTest.php`

**Interfaces:**
- Produces:
  - `Phase::Waiting|Launching|Reporting` со значениями `waiting`, `launching`, `reporting`
  - `PendingStart(string $uid, Phase $phase, ?string $reportStatus, ?string $failReason)`
  - `StateStore::load(): ?PendingStart`, `save(PendingStart)`, `delete()`
  - `RunLock::acquire(): bool`, `release(): void`. Повторный `acquire` другого экземпляра на тот же файл — `false`, пока первый не вызвал `release`.
  - `RunLogger::log(?string $uid, string $event): void`. Строка: `{DATE_ATOM} {uid или -} {event}\n`

- [ ] **Step 1: Write the failing tests**

Во временном каталоге.

- Сохранили `PendingStart('u1', Phase::Reporting, 'failed', 'start_failed')` — `load` возвращает те же четыре поля. `delete` — `load` возвращает `null`. Нет файла — `null`.
- Два `FileRunLock` на один путь: первый `acquire` true, второй false, после `release` первого второй true.
- `log('u1', 'taskkill')` дописывает строку, в которой есть `u1` и `taskkill`. `log(null, 'poll-empty')` пишет `-` и `poll-empty`.

- [ ] **Step 2: Run the tests and see them fail**

Expected: FAIL

- [ ] **Step 3: Implement**

`FileRunLock` создаёт родительский каталог и берёт `flock` с `LOCK_EX | LOCK_NB`. `FileStateStore` пишет JSON с полями `uid`, `phase`, `reportStatus`, `failReason` и читает его обратно. Незнакомая `phase` при чтении — исключение `\RuntimeException`.

- [ ] **Step 4: Run the tests and see them pass**

Expected: PASS

- [ ] **Step 5: Commit**

```bash
git commit -m "$(cat <<'EOF'
Хранить блокировку прохода, фазу старта и лог на диске.

EOF
)"
```

## Task 4: RunPass

**Files:**
- Create: `src/App/ServerControl/Clock.php`
- Create: `src/App/ServerControl/Sleeper.php`
- Create: `src/App/ServerControl/RunPass.php`
- Test: `test/AppTest/ServerControl/RunPassTest.php`

**Interfaces:**
- Consumes: `Settings`, `BackendClient`, `ProcessGateway`, `StateStore`, `RunLock`, `RunLogger`, `PendingCommand`, `StartReport`, `PendingStart`, `Phase`, `BackendException`.
- Produces:
  - `Clock::now(): float`, `Sleeper::sleep(int $seconds): void`
  - `RunPass::run(): int`
  - Конструктор `RunPass` принимает эти зависимости и `Settings`.

В тесте часы и сон — один объект: `sleep` прибавляет секунды к `now`. Шлюз процессов помнит `running`, число `kill` и `startBat`, и флаг «после kill процесс ещё жив». Бэкенд помнит число опросов, заготовленную команду и список отчётов; умеет бросить `BackendException` на опросе и на отчёте.

Порядок одного прохода, все `return` через `finally` с `release`:

1. `acquire` не удался → 0. Бэкенд не вызывать.
2. Есть состояние → к шагу 4, без опроса.
3. Нет состояния → `getPendingStart`. Исключение → лог `network-error`, 1, файла нет. `null` → лог `poll-empty`, 0. Тип не `Start` → сразу сохранить `reporting` / `failed` / `unknown_command`. Иначе сохранить `waiting` до любого вызова шлюза.
4. Фаза `waiting`. Пока `isRunning`: если `now - started >= waitTimeoutSeconds`, лог `taskkill`, `kill`, выйти из цикла; иначе один раз за этот заход залогировать `waiting` и `sleep(1)`. После цикла процесс ещё есть → `reporting` / `exe_still_running`. Файла bat нет → `reporting` / `bat_not_found`, `kill` повторно не вызывать. Иначе сохранить `launching` до `startBat`.
5. Фаза `launching`. Процесс есть → `reporting` / `started` / `null`, без `kill` и без `startBat`. Процесса нет → лог `start`, `startBat`. `false` → `reporting` / `start_failed`. `true` → `reporting` / `started`.
6. Фаза `reporting`. Лог `report`, `reportStart`. Исключение → лог `network-error`, 1, файл на месте. Успех → удалить файл. Итог `started` → 0, иначе 1.

- [ ] **Step 1: Write the failing tests**

Имена и итог:

- `testNoCommand` — выход 0, `startBat` и `kill` не вызывались, лог `poll-empty`.
- `testLockBusy` — выход 0, опросов 0.
- `testStartWhenExeAlreadyGone` — один `startBat`, отчёт `started`/`null`, файла состояния нет, выход 0. Первое действие со стором — `save` фазы `waiting`, и только потом `isRunning`.
- `testExeExitsBeforeTimeout` — `running` становится false на второй проверке, `kill` равен 0, затем один `start`.
- `testTimeoutThenKillThenStart` — таймаут 2, процесс жив, после `kill` мёртв. `kill` один, `sleep` суммарно 2, затем `start`.
- `testKillDoesNotClearExe` — после `kill` процесс жив, `startBat` равен 0, отчёт `exe_still_running`, выход 1, файла нет.
- `testMissingBat` — exe уже нет, файла bat нет, `startBat` равен 0, отчёт `bat_not_found`.
- `testStartRejected` — `startBat` возвращает false, отчёт `start_failed`, выход 1.
- `testUnknownType` — тип `Stop`, `isRunning` не вызывался, отчёт `unknown_command`, выход 1.
- `testResumeWaitingDoesNotPoll` — на диске `waiting`, опросов 0, exe нет, bat есть, один `start`.
- `testResumedWaitingUsesAFreshTimeout` — на диске `waiting`, таймаут 0, процесс жив и после `kill` мёртв. `sleep` равен 0, `kill` один, затем `start`.
- `testLaunchingWithLiveExeDoesNotKillOrStart` — на диске `launching`, процесс жив, `kill` 0, `startBat` 0, отчёт `started`, выход 0.
- `testLaunchingWithoutExeStartsOnce` — на диске `launching`, процесса нет, ровно один `start`.
- `testReportingOnlySendsReport` — на диске `reporting`/`failed`/`start_failed`, один отчёт с этими полями, `startBat` 0, `kill` 0, выход 1, файла нет.
- `testPollTransportFailureWritesNoState` — опрос бросает, выход 1, `save` не вызывался, в логе есть `network-error`.
- `testRejectedReportKeepsState` — отчёт бросает, выход 1, `load` всё ещё `reporting`.

Bat для успешных путей — пустой файл во временном каталоге, его путь в `Settings`.

- [ ] **Step 2: Run the test and see it fail**

Run: `vendor/bin/phpunit test/AppTest/ServerControl/RunPassTest.php --do-not-cache-result`

Expected: FAIL

- [ ] **Step 3: Implement `RunPass`**

Тело — порядок из блока Interfaces этой задачи. Часы и сон в прод-коде — `SystemClock`: `microtime(true)` и `sleep`.

- [ ] **Step 4: Run the test and see it pass**

Expected: PASS. Затем `vendor/bin/phpunit --do-not-cache-result` — весь набор зелёный.

- [ ] **Step 5: Commit**

```bash
git commit -m "$(cat <<'EOF'
Выполнять один проход старта игры по локальной фазе.

EOF
)"
```

## Task 5: Wire the command

**Files:**
- Create: `src/App/ServerControl/Process/WindowsProcessGateway.php`
- Create: `src/App/ServerControl/Backend/CurlHttpTransport.php`
- Create: `src/App/ServerControl/SystemClock.php`
- Create: `src/App/ServerControl/RunCommand.php`
- Create: `src/App/ServerControl/RunCommandFactory.php`
- Modify: `src/App/ConfigProvider.php`
- Modify: `README.md`
- Test: `test/AppTest/ServerControl/RunCommandTest.php`

**Interfaces:**
- Consumes: всё, что произвели задачи 1–4.
- Produces: команда контейнера `server-control:run` → `RunCommand`. `execute` возвращает `RunPass::run()` без своей логики.

`RunCommandFactory` собирает путь `{getcwd()}/data/poll.lock`, `{getcwd()}/data/pending-start.json`, `{getcwd()}/data/server-control.log`. URL клиента — `rtrim(backendBaseUrl, '/') . '/api/v1/endpoint'`.

`WindowsProcessGateway::isRunning` выполняет `tasklist /NH /FI "IMAGENAME eq {exeName}"` и считает процесс живым, если вывод содержит `exeName` без учёта регистра. Кавычки внутри `exeName` перед подстановкой удаляются. `kill` выполняет `taskkill /F /IM {exeName}` с тем же правилом для кавычек. `startBat` выполняет строку `BatStartLine::command`, код выхода 0 значит true.

- [ ] **Step 1: Write the failing test**

`RunCommandTest::testReturnsPassExitCode` поднимает настоящий `RunPass` на фейках из Task 4, бэкенд отдаёт `null`. `new RunCommand($pass)` и `$command->run(new ArrayInput([]), new BufferedOutput())` возвращают 0.

Второй тест не в PHPUnit, а командой после регистрации:

Run: `vendor/bin/laminas list --raw`

Expected: строка `server-control:run`.

- [ ] **Step 2: Run the PHPUnit test and see it fail**

Expected: FAIL, `RunCommand` нет.

- [ ] **Step 3: Implement the gateway, transport, factory, and config**

В `ConfigProvider::getDependencies` фабрика `RunCommand`. В `__invoke` добавить ключ `laminas-cli.commands['server-control:run'] = RunCommand::class`. `CurlHttpTransport` бросает `BackendException`, если `curl_exec` вернул `false`.

`README.md` заменить операторской инструкцией на русском:

- скопировать `server-control.local.php.dist` в `server-control.local.php`, вписать базовый URL бэкенда без пути, абсолютный путь bat и имя exe;
- запуск руками из корня проекта: `vendor/bin/laminas server-control:run`;
- планировщик: повтор каждые 15 секунд, «не запускать новый экземпляр», «только если пользователь вошёл в систему», тот же пользователь, что запускает bat; блокировка файла главнее этой галочки;
- бэкенд должен ответить контрактом из спецификации; правило «раз в 3 часа» живёт там, не здесь.

- [ ] **Step 4: Verify**

Run: `vendor/bin/phpunit --do-not-cache-result`

Expected: PASS

Run: `vendor/bin/laminas list --raw`

Expected: есть `server-control:run`

Run: `vendor/bin/phpcs src/App/ServerControl test/AppTest/ServerControl`

Expected: нет ошибок стандарта.

- [ ] **Step 5: Commit**

```bash
git add src/App/ConfigProvider.php src/App/ServerControl test/AppTest/ServerControl README.md
git commit -m "$(cat <<'EOF'
Подключить команду server-control:run к проходу старта.

EOF
)"
```
