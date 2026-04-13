# ==========================================
# 1. BASE STAGE (Общие зависимости)
# ==========================================
FROM php:8.3-fpm AS base

# 1. Копируем бинарник установщика расширений (Best Practice)
COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/

# 2. Устанавливаем только системные утилиты (БЕЗ libicu-dev, libpq-dev и прочего мусора)
RUN apt-get update && apt-get install -y \
    git \
    curl \
    zip \
    unzip \
    && rm -rf /var/lib/apt/lists/*

# 3. Ставим расширения одной чистой командой. 
# Утилита сама подтянет нужные системные библиотеки, соберет intl, pdo_pgsql, opcache и зачистит кэши.
RUN install-php-extensions \
    pdo \
    pdo_pgsql \
    zip \
    intl \
    opcache \
    redis

# Рабочая директория
WORKDIR /var/www/html

# ==========================================
# 2. DEV STAGE (Для локальной разработки)
# ==========================================
FROM base AS dev

# Копируем Composer из официального образа
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# В dev мы монтируем код через volumes в docker-compose,
# поэтому не копируем файлы проекта прямо сейчас.
CMD ["php-fpm"]

# ==========================================
# 3. TEST STAGE (Для CI/CD и прогона тестов)
# ==========================================
FROM base AS test

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer
COPY . .
# Устанавливаем все зависимости, включая dev-пакеты (например, PHPUnit/Pest)
RUN composer install --no-interaction --prefer-dist

# Команда для запуска тестов
CMD ["php", "artisan", "test"]

# ==========================================
# 4. PROD STAGE (Для боевого сервера)
# ==========================================
FROM base AS prod

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Копируем только файлы для установки зависимостей (для кэширования слоев)
COPY composer.json composer.lock ./
# Устанавливаем зависимости без запуска скриптов Laravel (так как самого artisan еще нет)
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader

# Копируем остальной код
COPY . .

# Генерируем оптимизированный автозагрузчик и запускаем скрипты (теперь artisan на месте)
RUN composer dump-autoload --optimize && composer run-script post-autoload-dump

# Выдаем права на папки, куда Laravel пишет логи и кэш
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

CMD ["php-fpm"]