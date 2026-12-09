<?php

/**
 * -------------------------------------------------------------------------
 * GLPI Private Mail plugin
 * -------------------------------------------------------------------------
 * @copyright Copyright (C) 2026 Rennan Brito
 * @license   GPLv3+ https://www.gnu.org/licenses/gpl-3.0.html
 * -------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace GlpiPlugin\Privatemail;

use CommonGLPI;
use Profile as CoreProfile;

/**
 * Adds the plugin rights matrix to the native GLPI profile form.
 */
class Profile extends CoreProfile
{
    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0): string
    {
        if (!$item instanceof CoreProfile || $withtemplate) {
            return '';
        }

        if (!self::canView()) {
            return '';
        }

        return self::createTabEntry(__('E-mail privado', 'privatemail'), 0, null, 'ti ti-mail');
    }

    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0): bool
    {
        if (!$item instanceof CoreProfile || $withtemplate || !self::canView()) {
            return false;
        }

        self::showRightsForm($item);

        return true;
    }

    /**
     * Display the plugin rights matrix for a profile.
     */
    public static function showRightsForm(CoreProfile $profile): void
    {
        $rights = [];

        foreach (Rights::labels() as $field => $label) {
            $rights[] = [
                'label'  => $label,
                'field'  => $field,
                'rights' => [READ => __('Permitido', 'privatemail')],
            ];
        }

        $can_edit = self::canUpdate();

        echo '<div class="spaced">';
        echo '<form method="post" action="' . htmlescape($profile->getFormURL()) . '">';

        // The method renders the matrix directly (it does not return HTML).
        $profile->displayRightsChoiceMatrix($rights, [
            'title'   => __('E-mail privado', 'privatemail'),
            'canedit' => $can_edit,
        ]);

        if ($can_edit) {
            echo '<div class="center mt-3">';
            echo \Html::hidden('id', ['value' => (int) $profile->getID()]);
            echo \Html::submit(_sx('button', 'Save'), ['name' => 'update']);
            echo '</div>';
        }

        \Html::closeForm();
        echo '</div>';
    }
}
