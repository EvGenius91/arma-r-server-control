# server-control

Программа на Windows запускает игровой сервер, когда `server-backend` отдаёт команду `Start`. Перед запуском control сам формирует bat из конфига и пишет его в `data/start.bat`.

## Конфиг

Скопировать `config/autoload/server-control.local.php.dist` в `config/autoload/server-control.local.php`. Этот файл читается при каждом запуске.

- `backend_base_url` — схема, хост и порт бэкенда, без пути. Клиент сам добавляет `/api/v1/endpoint`.
- `game_exe_path` — полный путь к exe игры.
- `game_args` — список аргументов запуска дословно, как в старом bat.
- `exe_name` — имя образа процесса, как в диспетчере задач.
- `wait_timeout_seconds` — сколько секунд ждать исчезновения exe перед `taskkill`. По умолчанию 180.

## Запуск

Из корня проекта:

```
vendor/bin/laminas server-control:run
```

Команда делает один проход и выходит. Команды нет — код 0. Сеть или неуспешный старт — код 1.

## Планировщик

Задача Windows Task Scheduler:

- повтор каждые 15 секунд;
- не запускать новый экземпляр, если задача уже выполняется;
- только если пользователь вошёл в систему, от имени того же пользователя, который запускает bat руками.

Пока проход ждёт exe, файл `data/poll.lock` не пускает вторую копию. Галочка планировщика эту блокировку не заменяет.

## Бэкенд

Очередь команд для control и правило рестарта, сейчас это около трёх часов, живут в `server-backend`. Эта программа только забирает `serverControl@getPendingStart` и отвечает `serverControl@reportStart`. Контракт — в `docs/superpowers/specs/2026-12-15-server-control-design.md`.
