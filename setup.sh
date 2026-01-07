BLUE='\033[0;34m'
GREEN='\033[0;32m'
RED='\033[0;31m'
NC='\033[0m' 

echo -e "${BLUE}---------------------"
echo -e " Initialisation du projet"
echo -e "---------------------"
echo ""
echo " 1) Initialisation des dépendances"
echo " 2) Executer le projet en mode dev"
echo " 3) Formater le code au format PSR-12"
echo ""

read -p "Entrez un numéro : " choice

function install() {
    echo -e "${GREEN}Installation des dépendances"
    php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
    php -r "if (hash_file('sha384', 'composer-setup.php') === 'dac665fdc30fdd8ec78b38b9800061b4150413ff2e3b6f88543c636f7cd84f6db9189d43a81e5503cda447da73c7e5b6') { echo 'Installer verified'; } else { echo 'Installer corrupt'; unlink('composer-setup.php'); exit(1); }"
    php composer-setup.php
    php -r "unlink('composer-setup.php');"

    php composer.phar install
    php bin/console tailwind:init
} 

function dev() {
    php bin/console tailwind:build --watch &
    symfony serve
}

function PSR12(){
    vendor/bin/phpcbf --standard=PSR12 src/
}

case $choice in
  1)
    install  
    ;;
  2)
    dev      
    ;;
  3)
    PSR12      
    ;;
  *)
    echo -e "${RED}Vous avez saisi un numéro non géré : $choice${NC}"
    exit 1
    ;;
esac