# Changelog

## 1.1.0 (2026-12-22)

### Évolutions

* Preuve de propriété en 1 clic : balise `<meta name="pathly-verification">` posée à la connexion.
* Signal « J'ai mis en ligne » (`POST /v1/sites/{site}/deployed`) et état du site avec les propositions de Pathly dans le tableau de bord du CMS.
* Textes en 6 langues (fr, en, es, de, it, pt-BR).

### Ce qui est prouvé, et ce qui ne l'est pas

* Prouvé par la CI : tests unitaires à 100 % des lignes et des branches sur les sources de Magento 2.4.6, 2.4.7, 2.4.8 et 2.4.9 ; installation, configuration, rejeu après `setup:upgrade` et désinstallation sur un vrai Magento 2.4.8-p3 en Docker, face à un simulateur de l'API Pathly.
* Pas prouvé : aucun essai réel contre l'API de production Pathly avec ce module (il a été fait le 29/12/2026 pour WordPress, PrestaShop, Joomla et Drupal, pas pour Magento). La lecture de la balise de vérification dans la réponse réelle de l'API n'est testée qu'avec une réponse enregistrée.
* Pas prouvé : installation réelle sur Magento 2.4.6, 2.4.7 et 2.4.9 (seuls les tests unitaires y passent), sur Adobe Commerce, en multi-boutiques et avec un thème autre que Luma.

## [1.0.1](https://github.com/Pathly-Monitoring/pathly-magento/compare/v1.0.0...v1.0.1) (2026-11-03)


### Corrections

* compatible PHP 8.5 et Magento 2.4.9 ([#2](https://github.com/Pathly-Monitoring/pathly-magento/issues/2)) ([b5b2f0e](https://github.com/Pathly-Monitoring/pathly-magento/commit/b5b2f0ee0ebb195fe5d827f48a264be24e20e639))

## 1.0.0 (2026-11-03)


### Évolutions

* module Pathly_Monitoring pour Magento 2.4.6 à 2.4.8 ([7eb32fe](https://github.com/Pathly-Monitoring/pathly-magento/commit/7eb32fe7c23a7fa223fc8f7f0a5f38dcf6a951ad))


### Corrections

* désinstallation propre aussi pour un module copié dans app/code ([a8fa4be](https://github.com/Pathly-Monitoring/pathly-magento/commit/a8fa4beda880f03a34f67d416f80874e1005c61a))
* encart du tableau de bord et propositions de Pathly lisibles ([97e9478](https://github.com/Pathly-Monitoring/pathly-magento/commit/97e9478ef17e62dba72c5962ebc0269ef3aaf9ea))
