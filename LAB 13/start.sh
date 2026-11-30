#!/bin/sh
# Запуск: ./start.sh   (затем откройте http://localhost:8000)
php -d upload_max_filesize=12M -d post_max_size=13M -S 0.0.0.0:8000 -t public public/index.php
