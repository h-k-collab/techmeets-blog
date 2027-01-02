# ===== ステージ1: PHP の部品(vendor)を作る =====
# Composer が入った公式イメージを、部品づくりの作業場にする
FROM composer:latest AS composer-builder
# 作業場所は /app
WORKDIR /app
# 部品の一覧表(2ファイル)だけを先にコピーする(変更がなければ、次回はキャッシュが効く)
COPY src/composer.json src/composer.lock ./
# 本番用の部品だけ入れる(開発用は除く)。--ignore-platform-reqs は、この作業場に無い PHP 拡張の確認を飛ばす指定
RUN composer install --no-dev --optimize-autoloader --no-scripts --ignore-platform-reqs

# ===== ステージ2: 画面の CSS/JS を作る =====
# Node.js が入った公式イメージを、画面づくりの作業場にする
FROM node:20 AS node-builder
# 作業場所は /app
WORKDIR /app
# npm の部品の一覧表を先にコピーする
COPY src/package*.json ./
# 一覧表どおりに、部品を入れる
RUN npm ci
# 画面の元(resources)をコピーする
COPY src/resources ./resources
# Vite・Tailwind・PostCSS の設定ファイルをコピーする(無いと、画面の CSS が作られない)
COPY src/vite.config.js src/tailwind.config.js src/postcss.config.js ./
# CSS/JS を作る(結果は public/build に出る)
RUN npm run build

# ===== ステージ3: Nginx 用イメージ(public/ を焼き込む。Docker Hub に、別イメージとして push する用) =====
# 軽い Nginx のイメージをもとにする
FROM nginx:alpine AS web
# Laravel の public/(画像や index.php など)をコピーする
COPY src/public /var/www/html/public
# ステージ2で作った CSS/JS をコピーする
COPY --from=node-builder /app/public/build /var/www/html/public/build
# アップロードされた画像を配信するためのリンク(public/storage → storage/app/public)を作る
RUN ln -sfn ../storage/app/public /var/www/html/public/storage

# ===== ステージ4: 最終イメージ(本番で動く、app) =====
# 軽い Alpine 版の PHP-FPM をもとにする
FROM php:8.2-fpm-alpine
# 作業場所は /var/www/html
WORKDIR /var/www/html

# Alpine の部品を、全部、最新にする(Trivy が見つけた busybox と sqlite-libs の脆弱性を直す)
RUN apk upgrade --no-cache

# 実行に必要な部品(libpng=画像、fcgi=ヘルスチェック用)を入れる
RUN apk add --no-cache libpng fcgi \
    # ビルド用の道具を「.build-deps」という名前でまとめて入れる(あとで消す)
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS libpng-dev \
    # PHP の拡張(DB接続、計算、画像、EXIF、プロセス管理)を入れる
    && docker-php-ext-install pdo_mysql bcmath gd exif pcntl \
    # ビルド用の道具を消して、サイズを小さくする
    && apk del .build-deps

# アップロード上限を10MBにし、タイムゾーンを日本時間にする(開発用 Dockerfile と同じ設定)
RUN printf "upload_max_filesize=10M\npost_max_size=10M\ndate.timezone=Asia/Tokyo\n" > /usr/local/etc/php/conf.d/app.ini

# php-fpm の ping 機能を有効にする(/ping に問い合わせると pong が返る)
RUN echo "ping.path = /ping" >> /usr/local/etc/php-fpm.d/zz-docker.conf

# ステージ1で作った vendor をコピーする
COPY --from=composer-builder /app/vendor ./vendor
# ステージ2で作った CSS/JS をコピーする
COPY --from=node-builder /app/public/build ./public/build
# Laravel のコード(src/ の中身)をコピーする
COPY src/ .

# 書き込みが必要なフォルダを作り(ログ用など)、持ち主を www-data にする
RUN mkdir -p storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache
# アップロード画像の公開用リンク(public/storage → storage/app/public)を作る
RUN ln -sfn ../storage/app/public public/storage

# root ではなく、www-data で動かす(乗っ取られたときの被害を小さくする)
USER www-data

# 30秒ごとに、php-fpm の /ping に問い合わせ、pong が返れば正常
HEALTHCHECK --interval=30s --timeout=3s --retries=3 \
  CMD SCRIPT_NAME=/ping SCRIPT_FILENAME=/ping REQUEST_METHOD=GET cgi-fcgi -bind -connect 127.0.0.1:9000 | grep -q pong || exit 1