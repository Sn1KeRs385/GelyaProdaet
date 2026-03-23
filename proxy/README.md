# Relay proxy для Bot API и webhook

Этот каталог нужен для отдельного VPS, через который будет идти весь трафик бота:

- входящие webhook запросы приходят на relay-домен;
- relay проверяет telegram secret и пересылает webhook на основное API с нейтральным заголовком;
- Laravel API отправляет Bot API запросы не напрямую, а на relay-домен;
- relay проксирует эти запросы в `https://api.telegram.org`.

Важно: полностью убрать telegram-специфику можно только на участке `VPS -> основное API`. На участке `Telegram -> VPS` заголовок `X-Telegram-Bot-Api-Secret-Token` обязателен, его задаёт сам Telegram.

## Файлы

- `index.php` — relay-скрипт;
- `.env.example` — пример переменных окружения;
- `nginx.conf` — шаблон server block для VPS;
- `Dockerfile` — образ для `php-fpm` с `curl`;
- `docker-compose.yml` — запуск только relay-скрипта в Docker.

## Переменные `.env`

Создайте рядом файл `.env` на основе `.env.example`.

- `RELAY_WEBHOOK_PATH` — нейтральный путь для webhook, например `/inbox/kidstyle72`;
- `RELAY_API_PREFIX` — префикс для Bot API relay, например `/bridge`;
- `RELAY_TARGET_API_URL` — URL основного API webhook, например `https://api.kidstyle72.ru/api/telegram/webhook`;
- `RELAY_AUTH_HEADER` — нейтральный заголовок для авторизации на основном API, обычно `X-Relay-Auth`;
- `RELAY_AUTH_SECRET` — общий секрет для участка `VPS -> основное API`;
- `RELAY_CONNECT_TIMEOUT` — таймаут соединения;
- `RELAY_TIMEOUT` — общий таймаут запроса;
- `TELEGRAM_WEBHOOK_TOKEN` — секрет для `setWebhook(secret_token=...)`;
- `TELEGRAM_API_BASE_URL` — обычно `https://api.telegram.org`.

## Настройка VPS

1. Установите пакеты:

```bash
sudo apt update
sudo apt install -y nginx docker.io docker-compose-plugin certbot python3-certbot-nginx
```

2. Скопируйте содержимое каталога `proxy/` на VPS, например в `/srv/kidstyle72-relay`.

3. Создайте `.env`:

```bash
cd /srv/kidstyle72-relay
cp .env.example .env
```

4. Заполните `.env`. Пример значений:

```env
RELAY_WEBHOOK_PATH=/inbox/ab13d9f2b6
RELAY_API_PREFIX=/bridge
RELAY_TARGET_API_URL=https://api.kidstyle72.ru/api/telegram/webhook
RELAY_AUTH_HEADER=X-Relay-Auth
RELAY_AUTH_SECRET=replace-with-long-random-value
RELAY_CONNECT_TIMEOUT=15
RELAY_TIMEOUT=120

TELEGRAM_WEBHOOK_TOKEN=replace-with-another-long-random-value
TELEGRAM_API_BASE_URL=https://api.telegram.org
```

5. Запустите `php-fpm` контейнер:

```bash
cd /var/www/bot-relay
sudo docker compose up -d --build
```

Контейнер поднимет `php-fpm` на `127.0.0.1:9070`, а `nginx` на хосте будет проксировать PHP-запросы в этот порт.

6. Подправьте `nginx.conf`:

- замените `relay.example.com` на ваш домен;
- убедитесь, что `root` указывает на `/var/www/bot-relay`;
- в контейнере используется путь `/var/www/bot-relay`, это важно для `SCRIPT_FILENAME`.

7. Подключите конфиг:

```bash
sudo cp nginx.conf /etc/nginx/sites-available/bot-relay.conf
sudo ln -s /etc/nginx/sites-available/bot-relay.conf /etc/nginx/sites-enabled/bot-relay.conf
sudo nginx -t
sudo systemctl reload nginx
```

8. Выпустите сертификат:

```bash
sudo certbot --nginx -d relay.kidstyle72.ru
sudo nginx -t
sudo systemctl reload nginx
```

Если домен будет другой, просто укажите его в команде `certbot` и в `server_name`.

## Обновление relay

После изменений в `index.php` или `Dockerfile`:

```bash
cd /var/www/bot-relay
sudo docker compose up -d --build
```

Посмотреть логи:

```bash
sudo docker compose logs -f
```

## Что указать в Laravel API

В `www/api/.env` на основном проекте заполните:

```env
BOT_RELAY_BASE_URL=https://relay.kidstyle72.ru/bridge
BOT_RELAY_WEBHOOK_URL=https://relay.kidstyle72.ru/inbox/kidstyle72
BOT_RELAY_AUTH_HEADER=X-Relay-Auth
BOT_RELAY_AUTH_SECRET=replace-with-long-random-value
TELEGRAM_WEBHOOK_TOKEN=replace-with-another-long-random-value
```

После этого:

1. очистите кэш конфига;
2. заново зарегистрируйте webhook.

```bash
php artisan config:clear
php artisan telegram:set-web-hook
```

## Проверка relay

### Проверка webhook relay

```bash
curl -i -X POST "https://relay.kidstyle72.ru/inbox/kidstyle72" \
  -H "Content-Type: application/json" \
  -H "X-Telegram-Bot-Api-Secret-Token: replace-with-another-long-random-value" \
  --data '{"update_id":1}'
```

Ожидаемый результат: ответ основного API, обычно `204 No Content`.

### Проверка Bot API relay

```bash
curl -i "https://relay.kidstyle72.ru/bridge/bot<token>/getWebhookInfo"
```

Если relay работает, вы получите стандартный ответ Telegram JSON.

## Переключение webhook

После настройки relay на основном API выполните:

```bash
php artisan telegram:set-web-hook
```

Потом проверьте:

```bash
curl "https://relay.kidstyle72.ru/bridge/bot<token>/getWebhookInfo"
```

В `url` должен стоять relay-адрес из `BOT_RELAY_WEBHOOK_URL`.

## Рекомендации по безопасности

- используйте разные секреты для `RELAY_AUTH_SECRET` и `TELEGRAM_WEBHOOK_TOKEN`;
- ограничьте входящие подключения к основному API по IP VPS, если есть такая возможность;
- не храните `.env` в репозитории;
- проверяйте, что в логах основного API больше не видно входящих `X-Telegram-*` заголовков;
- если меняете поддомен, достаточно обновить `BOT_RELAY_BASE_URL`, `BOT_RELAY_WEBHOOK_URL`, nginx `server_name` и сертификат.
