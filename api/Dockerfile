FROM php:8.5-cli

# PostgreSQL 드라이버와 Composer가 쓰는 압축 도구
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev unzip git \
    && docker-php-ext-install pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /app

# 의존성을 먼저 설치해 두면 코드만 바뀔 때 이 단계가 캐시된다
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-scripts --no-autoloader

COPY . .
RUN composer dump-autoload

EXPOSE 8000
CMD ["sh", "docker-entrypoint.sh"]
