# Формирование bat в server-control — дизайн

Дата: 2026-12-30.
Размер: небольшое изменение.
Связанное: `2026-12-15-server-control-design.md` (проход старта не меняется, кроме подготовки bat).

## Зачем

bat сейчас ведётся руками на Windows-машине, control только запускает файл по пути из конфига. Параметры запуска должны жить в локальном конфиге `server-control`: правка применяется сама к следующему старту, машина с игрой не зависит от ручного файла.

## Подходы

- **A. Формировать при каждом старте (выбран).** В фазе ожидания control пишет bat из конфига в `data/start.bat` и дальше запускает его как раньше. Правка конфига применяется к следующему старту.
- **B. Команда установки, bat рендерится один раз.** Отклонён: два шага — правка конфига плюс перегенерация, забываются.
- **Запуск exe напрямую без bat.** Отклонён: противоречит задаче и нынешней семантике окна.

## Решения

- **Конфиг.** Ключ `bat_path` заменяется на два: `game_exe_path` — полный путь к `ArmaReforgerServer.exe`, и `game_args` — список строк-аргументов дословно, как в нынешнем bat (`-config "..."`, `-addonsDir ...`). Значения переносятся с машины один к одному.
- **Settings.** `batPath` → `gameExePath` + `gameArgs` (`list<string>`). `SettingsFactory` требует, чтобы `game_args` был списком строк.
- **Содержимое bat.** Чистый билдер рядом с `BatStartLine` — `BatFile::content(exePath, args)`; каталог exe берётся по последнему `\` или `/`, как в `BatStartLine::command`. Формат:

  ```
  @echo off
  cd /d "<каталог exe>"
  start "" "<exe>" <аргументы через пробел>
  ```

  Конец строки — `\r\n`. Аргументы подставляются как есть, свои кавычки в них уже есть.
- **Запись файла.** `ProcessServiceInterface` получает `writeBat(path, content): bool` — true, если файл записан. Рядом с `startBat`, это работа с машиной игры.
- **Путь bat.** `WorkingDirectory::path() . '/data/start.bat'`, инжектится в `ServerControlService` фабрикой. `data/` в git не входит, как и остальные файлы там.
- **Момент формирования.** В `wait()`, когда exe погашен: вместо проверки `is_file(batPath)` — запись bat. **До** перевода фазы в `launching`: вход в `launching` по-прежнему означает «остался только вызов запуска». Запись не удалась — отчёт `start_failed`, exe к этому моменту уже погашен, повторно никого не убивать.
- **`launching` при повторном проходе** bat не перегенерирует: файл уже на диске с прошлого прохода, вызывается `startBat` по-прежнему.
- **`bat_not_found`** клиент больше не шлёт. Контракт с бэкендом не меняется: значение остаётся валидным в перечне `failReason`, просто не возникает.
- Формат батча и способ запуска через `start` прежние: окно такое же, как при ручном запуске.

## Что затрагивается

- `config/autoload/server-control.global.php`, `server-control.local.php.dist`, README — новые ключи вместо `bat_path`.
- `Contracts\ServerControlService\Dto\Settings`, `Services\ServerControlService\SettingsFactory`.
- `Contracts\ProcessService\ProcessServiceInterface`, `Services\ProcessService\ProcessService` (`writeBat`), новый `Services\ProcessService\BatFile`.
- `Services\ServerControlService\ServerControlServiceFactory` (путь bat), `ServerControlService` (`wait`, `launch`).

## Проверки

Логика на Linux, процессы и запись файла подменяются.

- Exe исчез, запись bat удалась — файл записан с содержимым из `game_exe_path` и `game_args`, затем один `start`, отчёт `started`.
- Запись bat не удалась — отчёт `start_failed`, `start` не вызывали.
- Случай `bat_not_found` больше не возникает: нет проверки файла перед формированием.
- Фаза `launching`, exe уже есть — не убивать, не второй `start`, только отчёт `started` (как было).
- Фаза `launching`, exe нет — один `start`, без перезаписи bat.
- Содержимое: каталог exe по последнему `\` и `/`, аргументы соединены пробелом, кавычки вокруг exe.

## Оставлено исполнителю

- Имя класса билдера (`BatFile`) и сигнатура `writeBat` в точности как здесь; тексты строк лога (`write-bat`).
- Экранирование в `cd /d` — тем же правилом, что в `BatStartLine` (`"` → `\"`), или без экранирования, если билдер проще.
