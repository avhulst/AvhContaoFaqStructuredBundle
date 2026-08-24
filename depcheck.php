<?php

declare(strict_types=1);

use ShipMonk\ComposerDependencyAnalyser\Config\Configuration;
use ShipMonk\ComposerDependencyAnalyser\Config\ErrorType;

return (new Configuration())
    // The DCA and the language files ship with the bundle but are not part of the
    // Composer autoload paths, so they have to be scanned explicitly —
    // tl_content.php references Doctrine\DBAL\Platforms\MySQLPlatform.
    ->addPathToScan(__DIR__.'/contao', false)
    // Contao convention: the manager plugin lives in require-dev, but its class sits
    // in src/ (the Managed Edition provides the package at runtime).
    ->ignoreErrorsOnPackage('contao/manager-plugin', [ErrorType::DEV_DEPENDENCY_IN_PROD])
    // The group widget is a runtime requirement of the DCA field, not a compile-time
    // dependency — no class of it is referenced directly.
    ->ignoreErrorsOnPackage('mvo/contao-group-widget', [ErrorType::UNUSED_DEPENDENCY])
;
