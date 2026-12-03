<?php

declare(strict_types=1);

namespace OCA\ApprovalReadOnly\Listener;

use OCA\Files\Event\LoadAdditionalScriptsEvent;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\Util;

/** @template-implements IEventListener<LoadAdditionalScriptsEvent> */
final class LoadFileActionsListener implements IEventListener {
    public function handle(Event $event): void {
        if (!$event instanceof LoadAdditionalScriptsEvent) {
            return;
        }
        // The menu is feature-gated by the compiled bundle. Never ship source imports
        // directly into a Files page: the package must be webpack-built first.
        if (is_file(__DIR__ . '/../../js/file-actions.js')) {
            Util::addScript('approvalreadonly', 'file-actions', 'files');
        }
    }
}
