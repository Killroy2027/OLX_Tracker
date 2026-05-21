<?php

return [
    'subscription' => [
        'created' => 'Лист підтвердження надіслано. Перевірте вашу пошту.',
        'confirmed' => 'Підписку успішно підтверджено.',
        'already_confirmed' => 'Підписку вже підтверджено.',
        'unsubscribed' => 'Вас успішно відписано.',
        'already_subscribed' => 'Цей email вже підписаний на це оголошення.',
        'too_many_pending' => 'Забагато непідтверджених підписок. Спочатку підтвердіть існуючі.',
        'invalid_confirm_token' => 'Невірний токен підтвердження.',
        'invalid_unsubscribe_token' => 'Невірний токен відписки.',
    ],
    'olx' => [
        'fetch_page_failed' => 'Не вдалося завантажити сторінку OLX.',
        'fetch_api_failed' => 'Не вдалося отримати дані з OLX API.',
        'listing_id_not_found' => 'Не вдалося знайти ID оголошення на сторінці OLX.',
        'listing_not_available' => 'Не вдалося отримати дані оголошення з OLX.',
    ],
    'validation' => [
        'olx_url' => 'Посилання має бути дійсним посиланням на оголошення OLX.ua.',
    ],
    'general' => [
        'error' => 'Помилка',
        'something_went_wrong' => 'Щось пішло не так.',
        'subscribe' => 'Підписатися',
        'subscribe_subtitle' => 'Підпишіться для відстеження ціни',
        'current_price' => 'Поточна ціна',
        'view_listing' => 'Переглянути оголошення',
    ],
    'email' => [
        'confirm_subject' => 'Підпишіться для відстеження ціни',
        'price_changed_subject' => 'Ціна змінилась: :title',
        'old_price' => 'Стара ціна',
        'new_price' => 'Нова ціна',
        'unsubscribe_link' => 'Відписатися',
        'listing_deactivated_subject' => 'Оголошення недоступне: :title',
        'listing_deactivated_body' => 'Оголошення, яке ви відстежували, більше не доступне на OLX.',
        'unsubscribed_subject' => 'Відписано: :title',
        'unsubscribed_body' => 'Вас відписано від відстеження ціни цього оголошення.',
    ],
];
