# OLX Price Tracker

Сервіс для відстеження зміни цін оголошень на OLX.ua.

Користувач вводить посилання на оголошення та email. Сервіс періодично перевіряє ціну та надсилає сповіщення при зміні.

**Стек:** Laravel 12, PHP 8.2, MySQL 8.0, Docker Compose

---

## Потік підписки

```mermaid
sequenceDiagram
    actor U as Користувач
    participant API as Laravel
    participant OLX as OLX.ua
    participant DB as MySQL
    participant Mail as SMTP

    U->>API: POST /api/subscribe {url, email}
    API->>OLX: Завантажити HTML сторінку
    OLX-->>API: ad-id=123456
    API->>OLX: GET /api/v1/offers/123456
    OLX-->>API: title, price, location...
    API->>DB: Зберегти listing + підписку
    API->>Mail: Лист підтвердження
    Mail-->>U: /confirm/{token}
    API-->>U: 201 Created

    U->>API: GET /confirm/{token}
    API->>DB: Підтвердити
    API-->>U: Підписку підтверджено

    U->>API: GET /unsubscribe/{token}
    API->>DB: Видалити підписку
    API->>Mail: Лист про відписку
    API-->>U: Ви відписались
```

---

## Потік перевірки цін

```mermaid
sequenceDiagram
    participant SCH as Scheduler
    participant PCS as PriceChecker
    participant OLX as OLX API
    participant DB as MySQL
    participant Mail as SMTP

    SCH->>PCS: Кожні 30 хв
    PCS->>DB: Активні оголошення (до 300)

    loop Кожне оголошення
        PCS->>OLX: Запит ціни
        alt Ціна змінилась
            PCS->>DB: Зберегти нову ціну + історію
            PCS->>Mail: Відправити лист зміни ціни
        else 404 — видалене
            PCS->>DB: Деактивувати оголошення
            PCS->>Mail: Відправити лист деактивації підписки
        else Помилка
            Note over PCS: Пропустити
        end
    end
```

---

## API

| Метод  | Шлях                   | Опис                    | Throttle  |
| ------ | ---------------------- | ----------------------- | --------- |
| `POST` | `/api/subscribe`       | Підписка `{url, email}` | 5 req/хв  |
| `GET`  | `/confirm/{token}`     | Підтвердження (HTML)    | 10 req/хв |
| `GET`  | `/unsubscribe/{token}` | Відписка (HTML)         | 10 req/хв |

---

## Запуск

```bash
git clone <repo-url> && cd OLX_Tracker
cp .env.example .env
docker compose up -d
docker compose exec php composer install
docker compose exec php php artisan key:generate
docker compose exec php php artisan migrate
```

| URL                   | Призначення               |
| --------------------- | ------------------------- |
| http://localhost:8080 | Додаток                   |
| http://localhost:8025 | MailHog (перегляд листів) |

## Тестування

```bash
docker compose exec php php artisan test --coverage
```

---

## Альтернативи реалізації

### 1. Отримання даних з OLX

| Підхід              | Переваги                                        | Недоліки                                           |
| ------------------- | ----------------------------------------------- | -------------------------------------------------- |
| Тільки HTML парсинг | Не залежить від API                             | Крихкі regex; сторінки ~200KB, часті зміни верстки |
| Тільки API          | Чистий JSON, стабільна структура                | Неможливо отримати дані без ID       |
| **Гібрид (обрано)** | HTML для ID, API для даних | Два HTTP-запити замість одного при підписці |

### 2. Відправка email

| Підхід                              | Переваги                                                  | Недоліки                                        |
| ----------------------------------- | --------------------------------------------------------- | ----------------------------------------------- |
| Events + Listeners                  | Слабка звʼязність, легко додати/змінити листи та способи їх відправки  | Надлишково для простого проєкту |
| **`Mail::send()` в сервісі (обрано)** | Все в одному місці, простіше зрозуміти що й де відправляється | У випадку зміни функціоналу чи класу листів необхідно змінювати в кожному сервісі окремо   |

