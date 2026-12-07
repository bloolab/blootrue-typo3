<?php

declare(strict_types=1);

namespace BlooLab\Blootrue\Connect;

use TYPO3\CMS\Core\Package\Event\AfterPackageDeactivationEvent;

/** Deactivating the extension tells BlooTrue (install counts stay real) and forgets the token. */
final class UninstallListener
{
    public function __invoke(AfterPackageDeactivationEvent $event): void
    {
        if ($event->getPackageKey() !== 'blootrue') {
            return;
        }
        Client::report('uninstalled');
        Client::disconnect();
    }
}
