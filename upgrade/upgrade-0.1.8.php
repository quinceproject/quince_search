<?php
/**
 * Quince
 *
 * @author    Quince Project <quinceproject@proton.me>
 * @copyright Since 2026 Marcin Gajewski
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

declare(strict_types=1);

use PrestaShop\PrestaShop\Adapter\EntityTranslation\EntityTranslatorFactory;
use PrestaShop\PrestaShop\Adapter\SymfonyContainer;
use Symfony\Contracts\Translation\TranslatorInterface;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * 0.1.8: zakładka modułu tłumaczy się na każdy język sklepu.
 *
 * Instalacje sprzed `wording` w `$this->tabs` mają nazwę tylko w `tab_lang`,
 * po angielsku, więc sklep z innym językiem pokazywał ją po angielsku. Zakładka
 * dostaje `wording` i `wording_domain`: z nich rdzeń tłumaczy nazwę
 * (TabTranslator), także przy doinstalowaniu kolejnego języka.
 *
 * Tylko klasy rdzenia: w trakcie aktualizacji w pamięci siedzą jeszcze stare
 * klasy modułu.
 *
 * @param Module $module
 */
function upgrade_module_0_1_8($module): bool
{
    $zakladki = [
        'AdminQuinceSearch' => 'Search',
    ];

    foreach ($zakladki as $klasa => $nazwa) {
        Db::getInstance()->update(
            'tab',
            ['wording' => pSQL($nazwa), 'wording_domain' => pSQL('Modules.Quincesearch.Admin')],
            "`class_name` = '" . pSQL($klasa) . "'"
        );
    }

    // Nazwy we wszystkich językach od nowa, z tłumaczeń modułów.
    $container = SymfonyContainer::getInstance();

    if ($container !== null) {
        $translator = $container->get(TranslatorInterface::class);
        $loader = $container->get('prestashop.translation.translator_language_loader');
        $loader->setIsAdminContext(true);

        foreach (Language::getLanguages(false) as $language) {
            try {
                $loader->loadLanguage($translator, $language['locale'], true, null);
                (new EntityTranslatorFactory($translator))->buildFromTableName('tab', $language['locale'])
                    ->translate((int) $language['id_lang'], (int) Context::getContext()->shop->id);
            } catch (Throwable $e) {
                // Nieudane odświeżenie nie może zatrzymać aktualizacji; nazwy zostają, jakie były.
            }
        }
    }

    return true;
}
