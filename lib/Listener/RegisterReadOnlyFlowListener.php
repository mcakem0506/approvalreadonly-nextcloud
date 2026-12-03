<?php
declare(strict_types=1);
namespace OCA\ApprovalReadOnly\Listener;

use NCU\WorkflowEngine\Events\RegisterRuntimeOperationsEvent;
use OCA\FilesAccessControl\Operation as FileAccessOperation;
use OCA\WorkflowEngine\Check\FileSystemTags;
use OCA\WorkflowEngine\Check\FileName;
use OCA\WorkflowEngine\Entity\File;
use OCA\WorkflowEngine\Helper\ScopeContext;
use OCA\WorkflowEngine\Manager as WorkflowManager;
use OCP\App\IAppManager;
use OCP\Constants;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\IConfig;
use OCP\SystemTag\ISystemTagManager;
use OCP\SystemTag\TagNotFoundException;
use OCP\WorkflowEngine\IManager;
use Psr\Log\LoggerInterface;

/** @template-implements IEventListener<RegisterRuntimeOperationsEvent> */
final class RegisterReadOnlyFlowListener implements IEventListener {
 public function __construct(
  private readonly ISystemTagManager $tags,
  private readonly IAppManager $apps,
  private readonly IConfig $config,
  private readonly LoggerInterface $log,
 ) {}
 public function handle(Event $event): void {
  if (!$event instanceof RegisterRuntimeOperationsEvent || !$this->apps->isEnabledForAnyone('files_accesscontrol')) { return; }
  $mgr = $event->getManager();
  if (!$mgr instanceof WorkflowManager) { return; }
  // Keep old pilot protection active until explicitly retired after migrations.
  try {
   $oldTag = $this->tags->getTag('Согласовано', true, false);
   $mgr->addRuntimeOperation('approvalreadonly', FileAccessOperation::class,
    'Legacy pilot read-only', [
     ['class'=>FileSystemTags::class,'operator'=>'is','value'=>(string)$oldTag->getId()],
     ['class'=>FileName::class,'operator'=>'is','value'=>'PILOT-approval-readonly-2026.docx'],
    ], json_encode(['permissions'=>Constants::PERMISSION_READ], JSON_THROW_ON_ERROR),
    new ScopeContext(IManager::SCOPE_ADMIN),File::class, []);
  } catch (TagNotFoundException $ex) { $this->log->warning('Legacy pilot tag absent', ['app'=>'approvalreadonly']); }
  // Guard for the new independent restricted tag; enabled only by explicit admin gate.
  if ($this->config->getAppValue('approvalreadonly','freeze_guard','off') !== 'on') { return; }
  try { $tag = $this->tags->getTag('Зафиксировано',true,false); }
  catch (TagNotFoundException $ex) {
   $this->log->error('Freeze guard enabled, tag missing', ['app'=>'approvalreadonly']); return;
  }
  $mgr->addRuntimeOperation('approvalreadonly', FileAccessOperation::class,
   'Owner-bound document freeze', [
    ['class'=>FileSystemTags::class,'operator'=>'is','value'=>(string)$tag->getId()],
   ], json_encode(['permissions'=>(Constants::PERMISSION_READ | Constants::PERMISSION_SHARE)], JSON_THROW_ON_ERROR),
   new ScopeContext(IManager::SCOPE_ADMIN),File::class, []);
 }
}
