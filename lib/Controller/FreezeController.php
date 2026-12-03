<?php
declare(strict_types=1);
namespace OCA\ApprovalReadOnly\Controller;
use OCA\ApprovalReadOnly\Service\FreezeService;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\OCSController;
use OCP\IRequest;
use OCP\IUserSession;
use Throwable;

final class FreezeController extends OCSController {
 public function __construct(string $appName,IRequest $request,
  private readonly FreezeService $freezes, private readonly IUserSession $users) {
  parent::__construct($appName,$request);
 }
 private function uid(): string {
  $id=$this->users->getUser()?->getUID();
  if (!$id) {throw new \RuntimeException('Login required');}
  return $id;
 }
 private function call(callable $func): DataResponse {
  try {return new DataResponse($func());}
  catch (Throwable $e) {
   // Do not leak detailed internal file paths or DB exception messages.
   return new DataResponse(['error'=>'Request denied or inconsistent state'], 409);
  }
 }
 #[NoAdminRequired]
 public function browse(string $path='/'): DataResponse {
  return $this->call(fn()=> $this->freezes->browse($path,$this->uid()));
 }
 #[NoAdminRequired]
 public function status(int $fileId): DataResponse {
  return $this->call(fn()=> $this->freezes->status($fileId,$this->uid()));
 }
 #[NoAdminRequired]
 public function history(int $fileId): DataResponse {
  return $this->call(fn()=> $this->freezes->history($fileId,$this->uid()));
 }
 #[NoAdminRequired]
 public function lock(int $fileId,string $reason=''): DataResponse {
  return $this->call(fn()=> $this->freezes->lock($fileId,$this->uid(),$reason));
 }
 #[NoAdminRequired]
 public function unlock(int $fileId): DataResponse {
  return $this->call(fn()=> $this->freezes->unlock($fileId,$this->uid()));
 }
}
