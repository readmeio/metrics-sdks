FROM alpine:3.24

ADD packages/php src/packages/php

RUN apk update
# PHP 8.5 compiles OPcache into the interpreter, so Alpine has no php85-opcache package.
# ctype and iconv are separate packages and Composer rejects the lock without them.
RUN apk add php85 \
    php85-ctype \
    php85-curl \
    php85-dom \
    php85-fileinfo \
    php85-fpm \
    php85-iconv \
    php85-mbstring \
    php85-openssl \
    php85-pdo \
    php85-phar \
    php85-session \
    php85-simplexml \
    php85-tokenizer \
    php85-xml \
    php85-xmlwriter
RUN ln -sf /usr/bin/php85 /usr/bin/php

# Install Composer
COPY --from=composer /usr/bin/composer /usr/bin/composer

# Set up the PHP SDK
WORKDIR /src/packages/php
ADD packages/php/composer*.json ./
RUN composer install

# Install Laravel
WORKDIR /src/packages/php/examples/laravel
ADD packages/php/examples/laravel/composer*.json ./
RUN composer install

CMD ["php", "artisan", "serve", "--host=0.0.0.0"]
