<?php
declare(strict_types=1);
namespace OCA\ApprovalReadOnly\AppInfo;

use NCU\WorkflowEngine\Events\RegisterRuntimeOperationsEvent;
use OCA\Files\Event\LoadAdditionalScriptsEvent;
use OCA\ApprovalReadOnly\Listener\LoadFileActionsListener;
use OCA\ApprovalReadOnly\Listener\RegisterReadOnlyFlowListener;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;

final class Application extends App implements IBootstrap {
 public const APP_ID = 'approvalreadonly';
 public function __construct() { parent::__construct(self::APP_ID); }
 public function register(IRegistrationContext $context): void {
  $context->registerEventListener(RegisterRuntimeOperationsEvent::class, RegisterReadOnlyFlowListener::class);
  $context->registerEventListener(LoadAdditionalScriptsEvent::class, LoadFileActionsListener::class);
 }
 public function boot(IBootContext $context): void {}
}
