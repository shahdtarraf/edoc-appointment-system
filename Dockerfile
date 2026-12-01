FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates openssl libcurl4-openssl-dev \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install mysqli pdo_mysql curl \
    && mkdir -p /var/lib/php/sessions \
    && chown -R www-data:www-data /var/lib/php/sessions \
    && printf '%s\n' \
        'session.save_path = "/var/lib/php/sessions"' \
        'session.cookie_httponly = 1' \
        'session.cookie_samesite = Lax' \
        'session.cookie_secure = 1' \
        'output_buffering = 4096' \
        'max_execution_time = 120' \
        'display_errors = Off' \
        'log_errors = On' \
        'expose_php = Off' \
        > /usr/local/etc/php/conf.d/edoc.ini \
    && a2enmod rewrite headers \
    && printf '%s\n' \
        '<Directory /var/www/html>' \
        '    Options -Indexes +FollowSymLinks' \
        '    AllowOverride All' \
        '    Require all granted' \
        '    DirectoryIndex index.php index.html' \
        '</Directory>' \
        > /etc/apache2/conf-available/edoc.conf \
    && a2enconf edoc

COPY docker/start-apache.sh /usr/local/bin/start-apache.sh
COPY docker/edoc-bootstrap-admin.php /usr/local/bin/edoc-bootstrap-admin.php
COPY docker/edoc-staging-seed.php /usr/local/bin/edoc-staging-seed.php
COPY database/staging_schema_only.sql /opt/edoc-sql/staging_schema_only.sql
COPY database/staging_specialties.sql /opt/edoc-sql/staging_specialties.sql
RUN chmod +x /usr/local/bin/start-apache.sh && chmod 0755 /usr/local/bin/edoc-bootstrap-admin.php /usr/local/bin/edoc-staging-seed.php

COPY doctor-appointment-system/ /var/www/html/

RUN chown -R www-data:www-data /var/www/html

ENV PORT=80

EXPOSE 80

CMD ["start-apache.sh"]
