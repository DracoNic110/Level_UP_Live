FROM php:8.4.3-fpm

# These arguments are supplied by docker-compose.yaml.
ARG user=lvul_admin
ARG uid=1000

# System libraries required by the PHP extensions and the video pipeline.
# libicu-dev is required to compile the intl extension.
RUN apt-get update && apt-get install -y --no-install-recommends \
    build-essential \
    autoconf \
    pkg-config \
    re2c \
    libicu-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    zlib1g-dev \
    git \
    curl \
    unzip \
    ffmpeg \
    && rm -rf /var/lib/apt/lists/*

# PHP extensions used by CodeIgniter and the application.
RUN docker-php-ext-install \
    pdo_mysql \
    mysqli \
    mbstring \
    exif \
    pcntl \
    bcmath \
    intl \
    zip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install gd

# Xdebug is available for local development.
RUN pecl install xdebug \
    && docker-php-ext-enable xdebug

# Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Non-root user for Composer and application commands.
RUN useradd --create-home --uid ${uid} --groups www-data,root ${user} \
    && mkdir -p /home/${user}/.composer \
    && chown -R ${user}:${user} /home/${user}

WORKDIR /var/www
USER ${user}
