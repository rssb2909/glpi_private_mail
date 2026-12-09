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

use GlpiPlugin\Privatemail\Config;
use Glpi\Application\View\TemplateRenderer;

\Session::checkLoginUser();

if (!Config::canView()) {
    throw new \Glpi\Exception\Http\AccessDeniedHttpException(
        __('Você não tem permissão para administrar este plugin.', 'privatemail')
    );
}

\Html::header(__('E-mail privado', 'privatemail'), '', 'config', 'plugin');

TemplateRenderer::getInstance()->display('@privatemail/config.html.twig', [
    'diagnostics' => Config::getDiagnostics(),
]);

\Html::footer();
