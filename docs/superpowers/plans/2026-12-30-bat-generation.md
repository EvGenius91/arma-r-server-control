# Формирование bat из конфига — план реализации

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** control сам формирует bat запуска игры из локального конфига (`game_exe_path` + `game_args`) и пишет его в `data/start.bat` перед запуском; ручной bat на машине больше не нужен.

**Architecture:** чистый билдер `BatFile::content` рядом с `BatStartLine`; запись файла через новый `ProcessServiceInterface::writeBat`; формирование происходит в `wait()` после погашения exe и **до** записи фазы `launching`. Контракт с бэкендом не меняется: `bat_not_found` больше не возникает.

**Tech Stack:** PHP 8.2+, Mezzio/Laminas, PHPUnit.

**Spec:** `docs/superpowers/specs/2026-12-30-bat-generation-design.md`

## Global Constraints

- `declare(strict_types=1);` во всех PHP-файлах; классы `final`; docblock'и по-русски, как в соседних файлах.
- Формат bat (конец строки `\r\n`, завершающий `\r\n` после последней строки):
  ```
  @echo off
  cd /d "<каталог exe>"
  start "" "<exe>" <аргументы через пробел>
  ```
  Каталог — по последнему `\` или `/`; нет ни одного — `.`. Кавычки вокруг каталога и exe — простые `"` без экранирования; аргументы подставляются как есть.
- Конфиг: `bat_path` удаляется; вместо него `game_exe_path` (строка) и `game_args` (список строк, по умолчанию `[]`). Имена ключей и значений — дословно эти.
- `failReason` — только из перечня бэкенда: `exe_still_running`, `bat_not_found`, `start_failed`, `unknown_command`. Сбой записи bat → `start_failed`. Клиент `bat_not_found` больше не шлёт; бэкенд не трогается.
- Сформированный bat: `data/start.bat` относительно `WorkingDirectory::path()`; `data/` в git не входит.
- Порядок в `wait()`: exe погашен → запись bat → лог `write-bat` → сохранение фазы `launching`. Фаза `launching` bat не перегенерирует.
- Проверки: `vendor/bin/phpunit` (зелёный), `vendor/bin/phpcs` (чисто). Псалм: `vendor/bin/psalm` без новых ошибок.

## Review Focus

- `game_args` с не-строковым элементом или не массивом — фабрика должна упасть с `InvalidArgumentException('game_args must be a list of strings')`, а не тихо привести к строке. Тест: Task 3, шаг 1.
- Путь exe без разделителей и путь с `/` вместо `\` — каталог `.` и корректный разрез по любому из двух разделителей. Тест: Task 1, шаг 1.
- Пустой `game_args` — bat с голым `start "" "exe"` без хвостового пробела. Тест: Task 1, шаг 1.
- Crash между записью bat и сохранением `launching`: повторный проход снова идёт по `waiting`, exe уже нет — bat перезаписывается тем же содержимым, один `start`. Покрыто `testResumeWaitingDoesNotPoll` + проверкой `writes` (Task 4).
- Файл `data/start.bat` удалён между проходами при фазе `launching`: `startBat` по отсутствующему файлу даёт неуспех `cmd` → `start_failed` (прежнее поведение, без перегенерации). Тест: Task 4, `testStartRejected`.

---

### Task 1: Билдер `BatFile` и вынос каталога из `BatStartLine`

**Files:**
- Create: `src/App/Services/ProcessService/BatFile.php`
- Modify: `src/App/Services/ProcessService/BatStartLine.php`
- Test: `test/AppTest/Services/ProcessService/BatFileTest.php`

**Interfaces:**
- Consumes: ничего.
- Produces: `BatFile::content(string $exePath, array $args): string` (`@param list<string> $args`); `BatStartLine::directory(string $path): string` (public static). Task 4 consumes оба.

- [ ] **Step 1: Write the failing test** — `test/AppTest/Services/ProcessService/BatFileTest.php`

```php
<?php

declare(strict_types=1);

namespace AppTest\Services\ProcessService;

use App\Services\ProcessService\BatFile;
use PHPUnit\Framework\TestCase;

final class BatFileTest extends TestCase
{
    public function testBuildsContentWithDirectoryAndArgs(): void
    {
        $content = BatFile::content('C:\Games\My Server\Game.exe', ['-config "C:\cfg.json"', '-maxFPS 60']);

        self::assertSame(
            "@echo off\r\n"
            . "cd /d \"C:\Games\My Server\"\r\n"
            . "start \"\" \"C:\Games\My Server\Game.exe\" -config \"C:\cfg.json\" -maxFPS 60\r\n",
            $content,
        );
    }

    public function testCutsDirectoryByForwardSlash(): void
    {
        $content = BatFile::content('/opt/games/Game.exe', []);

        self::assertSame("@echo off\r\ncd /d \"/opt/games\"\r\nstart \"\" \"/opt/games/Game.exe\"\r\n", $content);
    }

    public function testDirectoryDefaultsToDotWithoutSeparator(): void
    {
        $content = BatFile::content('Game.exe', []);

        self::assertSame("@echo off\r\ncd /d \".\"\r\nstart \"\" \"Game.exe\"\r\n", $content);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/phpunit test/AppTest/Services/ProcessService/BatFileTest.php`
Expected: FAIL — класс `BatFile` не найден.

- [ ] **Step 3: Implement** — в `BatStartLine` вынести вычисление каталога в `public static function directory(string $path): string` (тело — нынешние строки 22–28 из `command()`), `command()` вызывает `self::directory($batPath)`. Новый `BatFile::content`: строки из Global Constraints, склейка `implode("\r\n", $lines) . "\r\n"`; третий элемент — `'start "" "' . $exePath . '"' . ($args === [] ? '' : ' ' . implode(' ', $args))`.

- [ ] **Step 4: Run tests to verify they pass**

Run: `vendor/bin/phpunit test/AppTest/Services/ProcessService/`
Expected: PASS (включая прежний `BatStartLineTest`).

- [ ] **Step 5: Commit**

```bash
git add src/App/Services/ProcessService/BatFile.php src/App/Services/ProcessService/BatStartLine.php test/AppTest/Services/ProcessService/BatFileTest.php
git commit -m "Добавить билдер содержимого bat."
```

---

### Task 2: `writeBat` в ProcessService

**Files:**
- Modify: `src/App/Contracts/ProcessService/ProcessServiceInterface.php`
- Modify: `src/App/Services/ProcessService/ProcessService.php`
- Modify: `test/AppTest/Services/ServerControlService/Double/SpyProcess.php`
- Test: `test/AppTest/Services/ProcessService/ProcessServiceWriteBatTest.php`

**Interfaces:**
- Consumes: ничего.
- Produces: `ProcessServiceInterface::writeBat(string $path, string $content): bool` — true, если файл записан. Task 4 consumes. Двойник `SpyProcess` получает поля `int $writes`, `bool $writeOk`, `?string $lastWriteContent` — Task 4 consumes их в тестах.

- [ ] **Step 1: Write the failing test** — `test/AppTest/Services/ProcessService/ProcessServiceWriteBatTest.php`

```php
<?php

declare(strict_types=1);

namespace AppTest\Services\ProcessService;

use App\Services\ProcessService\ProcessService;
use PHPUnit\Framework\TestCase;

use function file_get_contents;
use function sys_get_temp_dir;
use function uniqid;

final class ProcessServiceWriteBatTest extends TestCase
{
    public function testWritesContentToPath(): void
    {
        $path = sys_get_temp_dir() . '/sc-write-bat-' . uniqid('', true) . '.bat';

        self::assertTrue((new ProcessService())->writeBat($path, '@echo off'));
        self::assertSame('@echo off', file_get_contents($path));
    }

    public function testFailsWhenTargetIsDirectory(): void
    {
        self::assertFalse((new ProcessService())->writeBat(sys_get_temp_dir(), '@echo off'));
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/phpunit test/AppTest/Services/ProcessService/ProcessServiceWriteBatTest.php`
Expected: FAIL — метода `writeBat` нет.

- [ ] **Step 3: Implement** — в интерфейсе объявить `writeBat` с docblock «Пишет bat на диск. true, если файл записан.»; в `ProcessService` — `return file_put_contents($path, $content) !== false;` (импорт `file_put_contents`). Обновить `SpyProcess`: поля `public int $writes = 0;`, `public bool $writeOk = true;`, `public ?string $lastWriteContent = null;` и реализация — счётчик, запомнить content, вернуть `writeOk`.

- [ ] **Step 4: Run whole suite to verify it passes**

Run: `vendor/bin/phpunit`
Expected: PASS (`SpyProcess` удовлетворяет интерфейсу, прежние тесты зелёные).

- [ ] **Step 5: Commit**

```bash
git add src/App/Contracts/ProcessService/ProcessServiceInterface.php src/App/Services/ProcessService/ProcessService.php test/AppTest/Services/ProcessService/ProcessServiceWriteBatTest.php test/AppTest/Services/ServerControlService/Double/SpyProcess.php
git commit -m "Писать bat на диск через ProcessService."
```

---

### Task 3: Конфиг `game_exe_path` + `game_args`

**Files:**
- Modify: `src/App/Contracts/ServerControlService/Dto/Settings.php`
- Modify: `src/App/Services/ServerControlService/SettingsFactory.php`
- Modify: `config/autoload/server-control.global.php`
- Modify: `config/autoload/server-control.local.php.dist`
- Modify: `README.md`
- Test: `test/AppTest/Services/ServerControlService/SettingsFactoryTest.php`

**Interfaces:**
- Consumes: ничего.
- Produces: `Settings::__construct(string $backendBaseUrl, string $gameExePath, array $gameArgs, string $exeName, int $waitTimeoutSeconds)`, публичные поля `string $gameExePath`, `array $gameArgs` (docblock `list<string>`). Task 4 consumes. `SettingsFactory` бросает `\InvalidArgumentException('game_args must be a list of strings')`, если `game_args` не массив или содержит не строку; отсутствие ключа — `[]`.

- [ ] **Step 1: Write the failing test** — переписать `SettingsFactoryTest`:

```php
public function testReadsServerControlKey(): void
{
    $settings = (new SettingsFactory())->__invoke([
        'server-control' => [
            'backend_base_url'     => 'http://127.0.0.1:8098',
            'game_exe_path'        => 'C:\Games\Server\Game.exe',
            'game_args'            => ['-config "C:\Games\server.json"', '-maxFPS 60'],
            'exe_name'             => 'Game.exe',
            'wait_timeout_seconds' => 15,
        ],
    ]);

    self::assertInstanceOf(Settings::class, $settings);
    self::assertSame('http://127.0.0.1:8098', $settings->backendBaseUrl);
    self::assertSame('C:\Games\Server\Game.exe', $settings->gameExePath);
    self::assertSame(['-config "C:\Games\server.json"', '-maxFPS 60'], $settings->gameArgs);
    self::assertSame('Game.exe', $settings->exeName);
    self::assertSame(15, $settings->waitTimeoutSeconds);
}

public function testDefaultsTimeoutAndEmptyArgsWhenMissing(): void
{
    $settings = (new SettingsFactory())->__invoke([
        'server-control' => [
            'backend_base_url' => 'http://127.0.0.1:8098',
            'game_exe_path'    => 'C:\Games\Server\Game.exe',
            'exe_name'         => 'Game.exe',
        ],
    ]);

    self::assertSame([], $settings->gameArgs);
    self::assertSame(180, $settings->waitTimeoutSeconds);
}

public function testRejectsNonStringArg(): void
{
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('game_args must be a list of strings');

    (new SettingsFactory())->__invoke([
        'server-control' => [
            'backend_base_url' => 'http://127.0.0.1:8098',
            'game_exe_path'    => 'C:\Games\Server\Game.exe',
            'game_args'        => ['-maxFPS', 60],
            'exe_name'         => 'Game.exe',
        ],
    ]);
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/phpunit test/AppTest/Services/ServerControlService/SettingsFactoryTest.php`
Expected: FAIL — ключей и свойств нет.

- [ ] **Step 3: Implement** — `Settings`: параметры `batPath` → `gameExePath`, `gameArgs` (docblock `list<string>`, порядок как в Produces). `SettingsFactory`: `game_exe_path` как прежний `bat_path`, для `game_args` — проверка из Produces и приведение `array_values($gameArgs)`. Конфиг-файлы: в `global.php` и `local.php.dist` заменить `'bat_path' => '',` на `'game_exe_path' => '',` + `'game_args' => [],`. README: в разделе «Конфиг» заменить пункт `bat_path` двумя (`game_exe_path` — полный путь к exe игры; `game_args` — аргументы дословно, как в старом bat) и добавить одну строку: control сам формирует bat из этих значений в `data/start.bat`.

- [ ] **Step 4: Run tests to verify they pass**

Run: `vendor/bin/phpunit test/AppTest/Services/ServerControlService/SettingsFactoryTest.php`
Expected: PASS. Полный прогон при этом красный (`ServerControlServiceTest`, `RunCommandTest` собирают `Settings` по старой сигнатуре) — это ожидаемо, чинится Task 4.

- [ ] **Step 5: Commit**

```bash
git add src/App/Contracts/ServerControlService/Dto/Settings.php src/App/Services/ServerControlService/SettingsFactory.php config/autoload/server-control.global.php config/autoload/server-control.local.php.dist README.md test/AppTest/Services/ServerControlService/SettingsFactoryTest.php
git commit -m "Заменить bat_path на путь exe и аргументы в конфиге."
```

---

### Task 4: Формирование bat в `wait()` и запуск

**Files:**
- Modify: `src/App/Services/ServerControlService/ServerControlService.php`
- Modify: `src/App/Services/ServerControlService/ServerControlServiceFactory.php`
- Modify: `test/AppTest/Services/ServerControlService/ServerControlServiceTest.php`
- Modify: `test/AppTest/Console/RunCommandTest.php`

**Interfaces:**
- Consumes: `BatFile::content(string, array): string`, `BatStartLine::directory()` (Task 1); `writeBat(string, string): bool`, `SpyProcess::$writes/$writeOk/$lastWriteContent` (Task 2); `Settings::$gameExePath/$gameArgs` (Task 3).
- Produces: `ServerControlService::__construct(..., ClockServiceInterface $clock, string $batPath)` — bat-путь последним параметром. Фабрика передаёт `WorkingDirectory::path() . '/data/start.bat'`.

- [ ] **Step 1: Update the failing tests** — `ServerControlServiceTest`:

  - harness: `Settings('http://127.0.0.1:8098', 'C:\Games\Server\Game.exe', ['-config "C:\Games\server.json"'], 'Game.exe', $timeout)`; вычислить `$bat = $batPath ?? $this->batFile();` и передать последним аргументом в `ServerControlService`. Конструктор `RunCommandTest` — те же изменения, последний аргумент `'/tmp/unused-start.bat'`.
  - `testStartWhenExeAlreadyGone`: добавить
    ```php
    self::assertSame(1, $harness['process']->writes);
    self::assertSame(
        BatFile::content('C:\Games\Server\Game.exe', ['-config "C:\Games\server.json"']),
        $harness['process']->lastWriteContent,
    );
    ```
    (импорт `App\Services\ProcessService\BatFile`).
  - `testMissingBat` → переименовать в `testWriteBatFailureReportsStartFailed`, вместо отсутствующего файла: `$harness['process']->writeOk = false;` и assertions: `starts === 0`, `writes === 1`, `failReason === 'start_failed'`.
  - `testLaunchingWithoutExeStartsOnce` и `testLaunchingWithLiveExeDoesNotKillOrStart`: добавить `self::assertSame(0, $harness['process']->writes);` — `launching` не перегенерирует.
  - `testStartRejected`: assertion без изменений — файл может отсутствовать, это по-прежнему `start_failed` через неуспех `startBat`.

- [ ] **Step 2: Run tests to verify they fail**

Run: `vendor/bin/phpunit test/AppTest/Services/ServerControlService/ test/AppTest/Console/`
Expected: FAIL — у сервиса нет параметра `batPath`, `writes` не вызывается.

- [ ] **Step 3: Implement** — `ServerControlService`: promoted-параметр `private string $batPath` после `$clock` (+ строка в docblock-конструкторе). В `wait()` заменить блок `is_file($this->settings->batPath)` (строки 156–158) на:

```php
$content = BatFile::content($this->settings->gameExePath, $this->settings->gameArgs);
if (! $this->processes->writeBat($this->batPath, $content)) {
    return $this->saveReport($state->uid, 'failed', 'start_failed');
}
$this->logger->log($state->uid, 'write-bat');
```

(импорт `App\Services\ProcessService\BatFile`). В `launch()` вызов `startBat($this->batPath)`. Фабрика: последний аргумент `WorkingDirectory::path() . '/data/start.bat'`.

- [ ] **Step 4: Run whole suite and static analysis**

Run: `vendor/bin/phpunit && vendor/bin/phpcs && vendor/bin/psalm`
Expected: всё зелёное, без новых замечаний.

- [ ] **Step 5: Commit**

```bash
git add src/App/Services/ServerControlService/ServerControlService.php src/App/Services/ServerControlService/ServerControlServiceFactory.php test/AppTest/Services/ServerControlService/ServerControlServiceTest.php test/AppTest/Console/RunCommandTest.php
git commit -m "Формировать bat из конфига перед запуском игры."
```

---

### Task 5: Финальная проверка

**Files:** без изменений кода.

- [ ] **Step 1: Убедиться, что старых ключей и свойств не осталось**

Run: `grep -rn 'bat_path\|batPath' src/ config/ test/ README.md`
Expected: пусто (упоминания `bat` в docblock'ах «запускает bat» допустимы; `bat_not_found` в контракте бэкенда не трогается и в этом репозитории не ищется).

- [ ] **Step 2: Полная проверка**

Run: `vendor/bin/phpunit && vendor/bin/phpcs && vendor/bin/psalm`
Expected: зелёные, замечаний нет.

- [ ] **Step 3: Если шаг 1 нашёл лишнее — исправить и закоммитить; иначе коммита нет.**
