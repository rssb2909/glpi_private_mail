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

require __DIR__ . '/../../../tests/bootstrap.php';

// GLPI only autoloads the `GlpiPlugin\Privatemail\` namespace from `src/`.
// Register the test namespace so support classes under `tests/` are found.
spl_autoload_register(static function (string $class): void {
    $prefix = 'GlpiPlugin\\Privatemail\\Tests\\';

    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = __DIR__ . '/' . $relative . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});

if (!\Plugin::isPluginActive('privatemail')) {
    throw new RuntimeException('O plugin privatemail precisa estar ativo no banco de testes.');
}
