# FindIt - PHP 8.2 + Apache image
FROM php:8.2-apache

# PDO MySQL driver (the only extension we need; fileinfo is built in).
RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite headers

# Serve the public/ folder as the web root and allow .htaccess files.
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && printf '<Directory ${APACHE_DOCUMENT_ROOT}>\n    AllowOverride All\n    Require all granted\n</Directory>\n' \
       > /etc/apache2/conf-available/findit.conf \
    && a2enconf findit

# PHP settings: production defaults, upload limits a bit above our 2 MB rule
# (so PHP itself does not cut the request before we can show a nice error).
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'upload_max_filesize = 4M\npost_max_size = 8M\nexpose_php = Off\n' \
       > "$PHP_INI_DIR/conf.d/findit.ini"

# Hide Apache version details.
RUN printf 'ServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-available/security-findit.conf \
    && a2enconf security-findit

# Copy the application and make the uploads folder writable by Apache.
COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html/public/uploads \
    && chmod 755 /var/www/html/public/uploads

EXPOSE 80
