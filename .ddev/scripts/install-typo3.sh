#!/bin/bash
# Usage: install-typo3.sh <12|13|14>
set -e

V=$1
VERSION=v$V
SITE_URL="https://${VERSION}.${DDEV_SITENAME}.ddev.site/"
DIR=/var/www/html/$VERSION
EXT_DIR=/var/www/$EXTENSION_KEY
SITEPACKAGE_DIR=$EXT_DIR/Build/extensions/sitepackage
MYSQL=(mysql -h db -u root -proot)

rm -rf "${DIR:?}"/* "$DIR"/.[!.]*
mkdir -p "$DIR"
echo "{}" > "$DIR/composer.json"
composer config extra.typo3/cms.web-dir public -d "$DIR"
composer config "repositories.$EXTENSION_KEY" path "$EXT_DIR" -d "$DIR"
composer config repositories.sitepackage path "$SITEPACKAGE_DIR" -d "$DIR"
composer config --no-plugins allow-plugins.typo3/cms-composer-installers true -d "$DIR"
composer config --no-plugins allow-plugins.typo3/class-alias-loader true -d "$DIR"
# v12 is ELTS-only: every public 12.4 release has advisories fixed only in paid releases; remove with v12
if [ "$V" = 12 ]; then
    composer config policy.advisories.block false -d "$DIR"
fi
composer req --no-progress -n -d "$DIR" \
    "typo3/minimal:^$V" \
    "typo3/cms-workspaces:^$V" \
    "typo3/cms-dashboard:^$V" \
    "typo3/cms-fluid-styled-content:^$V" \
    "typo3/cms-rte-ckeditor:^$V" \
    "typo3/cms-lowlevel:^$V" \
    "typo3/cms-setup:^$V" \
    "typo3/cms-beuser:^$V" \
    "typo3/cms-belog:^$V" \
    "typo3/cms-redirects:^$V" \
    "typo3/cms-info:^$V" \
    "$PACKAGE_NAME:*@dev" \
    "yoast-seo-for-typo3/sitepackage:*@dev"

cd "$DIR"

"${MYSQL[@]}" -e "DROP DATABASE IF EXISTS ${VERSION}; CREATE DATABASE ${VERSION};"
# No --create-site: demo.sql brings the page tree and the site config is written below
vendor/bin/typo3 setup -n --dbname="$VERSION" --password="$TYPO3_DB_PASSWORD" --admin-user-password="$TYPO3_SETUP_ADMIN_PASSWORD"

mkdir -p config/sites/main
cat > config/sites/main/config.yaml <<YAML
base: '${SITE_URL}'
rootPageId: 1
websiteTitle: 'Tea Guide'
dependencies:
  - yoast-seo-for-typo3/sitepackage
languages:
  -
    title: English
    enabled: true
    languageId: 0
    base: /
    locale: en_US.UTF-8
    navigationTitle: English
    flag: us
  -
    title: Dutch
    enabled: true
    languageId: 1
    base: /nl/
    locale: nl_NL.UTF-8
    navigationTitle: Nederlands
    flag: nl
    fallbackType: strict
  -
    title: German
    enabled: true
    languageId: 2
    base: /de/
    locale: de_DE.UTF-8
    navigationTitle: Deutsch
    flag: de
    fallbackType: strict
routeEnhancers:
  News:
    type: Extbase
    limitToPages: [6]
    extension: News
    plugin: Pi1
    routes:
      - routePath: '/{news-title}'
        _controller: 'News::detail'
        _arguments:
          news-title: news
    defaultController: 'News::list'
    aspects:
      news-title:
        type: PersistedAliasMapper
        tableName: tx_news_domain_model_news
        routeFieldName: path_segment
  Minimal:
    type: Extbase
    limitToPages: [5]
    extension: Sitepackage
    plugin: Minimal
    routes:
      - routePath: '/{minimal-slug}'
        _controller: 'Record::minimalDetail'
        _arguments:
          minimal-slug: minimal
    defaultController: 'Record::minimalList'
    aspects:
      minimal-slug:
        type: PersistedAliasMapper
        tableName: tx_sitepackage_domain_model_minimal
        routeFieldName: slug
YAML

cat > config/system/additional.php <<'PHP'
<?php

$GLOBALS['TYPO3_CONF_VARS']['BE']['debug'] = true;
$GLOBALS['TYPO3_CONF_VARS']['FE']['debug'] = true;
$GLOBALS['TYPO3_CONF_VARS']['SYS']['devIPmask'] = '*';
$GLOBALS['TYPO3_CONF_VARS']['SYS']['displayErrors'] = 1;
$GLOBALS['TYPO3_CONF_VARS']['SYS']['trustedHostsPattern'] = '.*';
$GLOBALS['TYPO3_CONF_VARS']['SYS']['features']['security.backend.enforceReferrer'] = false;
$GLOBALS['TYPO3_CONF_VARS']['MAIL']['transport'] = 'smtp';
$GLOBALS['TYPO3_CONF_VARS']['MAIL']['transport_smtp_server'] = 'localhost:1025';
$GLOBALS['TYPO3_CONF_VARS']['MAIL']['defaultMailFromAddress'] = 'admin@example.com';
$GLOBALS['TYPO3_CONF_VARS']['GFX']['processor'] = 'ImageMagick';
$GLOBALS['TYPO3_CONF_VARS']['GFX']['processor_path'] = '/usr/bin/';
PHP

vendor/bin/typo3 extension:setup
"${MYSQL[@]}" "$VERSION" < "$SITEPACKAGE_DIR/Resources/Private/Data/demo.sql"

# v12 has no site sets; remove this block when dropping v12
if [ "$V" = 12 ]; then
    "${MYSQL[@]}" "$VERSION" -e "INSERT INTO sys_template (uid, pid, title, root, clear, include_static_file) VALUES (1, 1, 'Root', 1, 3, 'EXT:fluid_styled_content/Configuration/TypoScript/,EXT:news/Configuration/TypoScript,EXT:sitepackage/Configuration/TypoScript/');"
fi

vendor/bin/typo3 referenceindex:update
cp ~/favicon.ico public/
vendor/bin/typo3 cache:flush

for path in "" nl/ de/ news/first-flush-darjeeling-has-arrived minimal-records/iced-green-tea typo3/; do
    curl -fsS -o /dev/null "${SITE_URL}${path}" || { echo "Smoke check failed: ${SITE_URL}${path}"; exit 1; }
done

cat <<TXT

TYPO3 $V ready: ${SITE_URL}typo3/
  admin  / $TYPO3_SETUP_ADMIN_PASSWORD
  editor / $TYPO3_SETUP_ADMIN_PASSWORD (mounts: Green tea, Storage)

Next: in the LIVE workspace open Yoast SEO > Crawler and index the site,
so linking suggestions and the overviews have analysis data.
TXT
