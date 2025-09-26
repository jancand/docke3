FROM php:8.2-apache

ENV APACHE_DOCUMENT_ROOT=/var/www/html

# Extensiones PHP necesarias
RUN docker-php-ext-install pdo pdo_mysql

# Activar módulos de Apache
RUN a2enmod rewrite headers

# Ajustar DocumentRoot y permitir .htaccess
RUN sed -ri "s#DocumentRoot /var/www/html#DocumentRoot ${APACHE_DOCUMENT_ROOT}#g" /etc/apache2/sites-available/*.conf && \
    sed -ri "s#<Directory /var/www/>#<Directory ${APACHE_DOCUMENT_ROOT}/>#g" /etc/apache2/apache2.conf && \
    printf '<Directory "%s">\n\tAllowOverride All\n\tRequire all granted\n</Directory>\n' "${APACHE_DOCUMENT_ROOT}" \
      > /etc/apache2/conf-available/documentroot-override.conf && \
    a2enconf documentroot-override
