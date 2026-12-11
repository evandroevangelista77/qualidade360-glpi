#!/bin/sh
# Copia o plugin para o lab (evandro@192.168.0.45), confere a sintaxe, instala/atualiza e ativa.
# Uso: sh tools/deploy_lab.sh [--reinstall]           -> GLPI 12 (/var/www/glpi)
#      GLPI_DIR=/var/www/glpi11test sh tools/deploy_lab.sh  -> GLPI 11 de teste (só CLI, sem endereço web)
set -e
cd "$(dirname "$0")/.."
DIR="${GLPI_DIR:-/var/www/glpi}"
COPYFILE_DISABLE=1 tar -czf - --exclude .git --exclude node_modules --exclude "frontend" --exclude docs . | ssh evandro@192.168.0.45 "rm -rf /tmp/q36 && mkdir -p /tmp/q36 && tar -xzf - -C /tmp/q36 \
 && for f in \$(find /tmp/q36 -name '*.php'); do php -l \$f | grep -v '^No syntax' || true; done \
 && sudo rsync -a --delete /tmp/q36/ $DIR/plugins/qualidade360/ && sudo chown -R www-data:www-data $DIR/plugins/qualidade360 \
 && cd $DIR && if [ '$1' = '--reinstall' ]; then yes | sudo -u www-data php bin/console plugin:uninstall qualidade360 | tail -1; fi \
 && sudo -u www-data php bin/console plugin:install qualidade360 -u glpi --force | tail -1 && sudo -u www-data php bin/console plugin:activate qualidade360 | tail -1"
