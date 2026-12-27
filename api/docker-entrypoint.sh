#!/bin/sh
# 컨테이너가 뜰 때마다 실행된다: .env 준비 → 마이그레이션 → 시드 → 서버 시작
set -e

if [ ! -f .env ]; then
    cp .env.example .env
    php artisan key:generate --force
fi

php artisan migrate --force
php artisan db:seed --force

exec php artisan serve --host=0.0.0.0 --port=8000
