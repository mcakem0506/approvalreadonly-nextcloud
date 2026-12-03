<?php
declare(strict_types=1);
namespace OCA\ApprovalReadOnly\Service;

use OCP\Constants;
use OCP\Files\File;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use OCP\IDBConnection;
use OCP\IConfig;
use OCP\IUserManager;
use OCP\SystemTag\ISystemTagManager;
use OCP\SystemTag\ISystemTagObjectMapper;
use OCP\SystemTag\TagNotFoundException;
use OCP\App\IAppManager;
use RuntimeException;

/**
 * Development preview. Fail closed on inconsistent lock metadata.
 * DB row is unique by file ID. All writes are serialized using the DB row;
 * this is not yet independently verified against parallel ONLYOFFICE callbacks.
 */
final class FreezeService {
 public function __construct(
  private readonly IRootFolder $root,
  private readonly IDBConnection $db,
  private readonly IConfig $config,
  private readonly ISystemTagManager $tagManager,
  private readonly ISystemTagObjectMapper $tagMap,
  private readonly IAppManager $apps,
  private readonly IUserManager $userManager,
 ) {}
 private function node(int $fileId, string $uid): File {
  $folder=$this->root->getUserFolder($uid);
  $items=$folder->getById($fileId);
  if (count($items) !== 1 || !($items[0] instanceof File)) {
   throw new RuntimeException('File unavailable or ambiguous in your user view');
  }
  if (!(($items[0]->getPermissions() & Constants::PERMISSION_READ) === Constants::PERMISSION_READ)) {
   throw new RuntimeException('Read access required');
  }
  return $items[0];
 }
 private function tagId(): string {
  $tag=$this->tagManager->getTag('Зафиксировано', true, false);
  if ($tag->isUserAssignable() || !$tag->isUserVisible()) {
   throw new RuntimeException('Freeze tag is not restricted and visible');
  }
  return (string)$tag->getId();
 }
 private function isTagged(int $fileId, string $tagId): bool {
  return in_array($tagId, array_map('strval', $this->tagMap->getTagIdsForObjects([(string)$fileId], 'files')[(string)$fileId] ?? []), true);
 }
 private function displayName(?string $uid): ?string {
  if ($uid === null || $uid === '') {return null;}
  $user=$this->userManager->get($uid);
  return $user ? $user->getDisplayName() : $uid;
 }
 private function row(int $fileId, bool $forUpdate=false): ?array {
  $qb=$this->db->getQueryBuilder();
  $qb->select('*')->from('approvalreadonly_locks')->where($qb->expr()->eq('file_id',$qb->createNamedParameter($fileId)));
  // Cross-DB write serialization is covered by unique constraint and transaction;
  // not a substitute for an external storage fencing primitive.
  $r=$qb->executeQuery()->fetchAssociative();
  return $r ?: null;
 }
 private function audit(int $fileId,string $uid,string $action,string $result,?string $reason=null): void {
  $qb=$this->db->getQueryBuilder();
  $qb->insert('approvalreadonly_audit')->values([
   'file_id'=>$qb->createNamedParameter($fileId),
   'actor_uid'=>$qb->createNamedParameter($uid),
   'action'=>$qb->createNamedParameter($action),
   'result'=>$qb->createNamedParameter($result),
   'reason'=>$qb->createNamedParameter($reason),
   'created_at'=>$qb->createNamedParameter(time()),
  ])->executeStatement();
 }
 public function browse(string $path,string $uid): array {
  if (strlen($path)>4096 || str_contains($path,"\0") || str_contains($path,'..') || !str_starts_with($path,'/')) {
   throw new RuntimeException('Invalid folder');
  }
  $userFolder=$this->root->getUserFolder($uid);
  $node=$path==='/'?$userFolder:$userFolder->get(ltrim($path,'/'));
  if (!$node instanceof Folder || ($node->getPermissions() & Constants::PERMISSION_READ)===0) {
   throw new RuntimeException('Folder not readable');
  }
  $items=[];
  foreach ($node->getDirectoryListing() as $item) {
   if (($item->getPermissions() & Constants::PERMISSION_READ)===0) { continue; }
   if (!$item instanceof File && !$item instanceof Folder) {continue;}
   $items[]=['id'=>$item->getId(),'name'=>$item->getName(),'folder'=>$item instanceof Folder,
    'path'=>rtrim($path,'/').'/'.$item->getName()];
  }
  usort($items, static fn($a,$b)=>($b['folder']<=>$a['folder']) ?: strnatcasecmp($a['name'],$b['name']));
  return ['path'=>$path,'items'=>$items];
 }
 public function status(int $fileId,string $uid): array {
  $node=$this->node($fileId,$uid);
  $row=$this->row($fileId);
  $tag=$this->tagId();
  $tagged=$this->isTagged($fileId,$tag);
  $consistent=($row !== null && $row['status']==='active') === $tagged;
  // Resolve only through the current user's file view. Never expose another user's storage path.
  $userFolder=$this->root->getUserFolder($uid);
  $relativePath=$userFolder->getRelativePath($node->getPath());
  if ($relativePath === null) {
   throw new RuntimeException('File is outside your user view');
  }
  return [
   'fileId'=>$fileId,
   'fileName'=>$node->getName(),
   'filePath'=>'/' . ltrim($relativePath, '/'),
   'locked'=>$tagged,
   'consistent'=>$consistent,
   'lockerUid'=>$tagged && $row && $row['status']==='active' ? $row['locker_uid'] : null,
   'lockerName'=>$tagged && $row && $row['status']==='active' ? $this->displayName($row['locker_uid']) : null,
   'lockedAt'=>$tagged && $row && $row['status']==='active' ? (int)$row['created_at'] : null,
   'canLock'=>$this->guardReady() && $consistent && !$tagged && (($node->getPermissions() & Constants::PERMISSION_UPDATE)!==0),
   'canUnlock'=>$consistent && $tagged && $row && $row['locker_uid']===$uid,
  ];
 }
 /** Read-only history; requires the same file visibility check as status(). */
 public function history(int $fileId,string $uid): array {
  $this->node($fileId,$uid);
  $qb=$this->db->getQueryBuilder();
  $qb->select('id','actor_uid','action','result','reason','created_at')
   ->from('approvalreadonly_audit')
   ->where($qb->expr()->eq('file_id',$qb->createNamedParameter($fileId)))
   ->orderBy('id','DESC')->setMaxResults(100);
  $rows=$qb->executeQuery()->fetchAllAssociative();
  $events=[];
  foreach ($rows as $item) {
   $events[]=['id'=>(int)$item['id'], 'actorUid'=>$item['actor_uid'],
    'actorName'=>$this->displayName($item['actor_uid']),
    'action'=>$item['action'], 'result'=>$item['result'],
    'reason'=>$item['reason'], 'createdAt'=>(int)$item['created_at']];
  }
  return ['fileId'=>$fileId,'events'=>$events];
 }
 private function guardReady(): bool {return $this->config->getAppValue('approvalreadonly','freeze_guard','off') === 'on' && $this->apps->isEnabledForAnyone('files_accesscontrol');}
 private function ready(): void {
  if (!$this->guardReady()) {
   throw new RuntimeException('Freeze guard disabled; refusing state change');
  }
 }
 public function lock(int $fileId,string $uid,string $reason): array {
  $this->ready();
  $node=$this->node($fileId,$uid);
  if (($node->getPermissions() & Constants::PERMISSION_UPDATE)===0) {throw new RuntimeException('Update permission required');}
  $reason=trim($reason);
  if ($reason === '') {throw new RuntimeException('Reason is required');}
  if (mb_strlen($reason)>1000) {throw new RuntimeException('Reason too long');}
  $tagId=$this->tagId();
  $this->db->beginTransaction();
  try {
   $old=$this->row($fileId);
   if ($old && $old['status']!=='released') {throw new RuntimeException('Already locked or inconsistent');}
   if ($this->isTagged($fileId,$tagId)) {throw new RuntimeException('Tag already present without active lock');}
   $qb=$this->db->getQueryBuilder();
   if ($old) {
    $qb->update('approvalreadonly_locks')->set('locker_uid',$qb->createNamedParameter($uid))
     ->set('status',$qb->createNamedParameter('locking'))->set('reason',$qb->createNamedParameter($reason))
     ->set('file_etag',$qb->createNamedParameter($node->getEtag()))
     ->set('created_at',$qb->createNamedParameter(time()))->set('released_at',$qb->createNamedParameter(null))
     ->where($qb->expr()->eq('file_id',$qb->createNamedParameter($fileId)))->executeStatement();
   } else {
    $qb->insert('approvalreadonly_locks')->values([
     'file_id'=>$qb->createNamedParameter($fileId), 'locker_uid'=>$qb->createNamedParameter($uid),
     'status'=>$qb->createNamedParameter('locking'), 'reason'=>$qb->createNamedParameter($reason),
     'file_etag'=>$qb->createNamedParameter($node->getEtag()),
     'created_at'=>$qb->createNamedParameter(time()),
    ])->executeStatement();
   }
   $this->tagMap->assignTags((string)$fileId,'files',[$tagId]);
   $qb=$this->db->getQueryBuilder();
   $qb->update('approvalreadonly_locks')->set('status',$qb->createNamedParameter('active'))
    ->where($qb->expr()->eq('file_id',$qb->createNamedParameter($fileId)))->executeStatement();
   $this->audit($fileId,$uid,'lock','success',$reason);
   $this->db->commit();
  } catch (\Throwable $e) {
   $this->db->rollBack();
   // An orphan tag can remain after rollback; it is intentionally NOT stripped automatically.
   throw $e;
  }
  return $this->status($fileId,$uid);
 }
 public function unlock(int $fileId,string $uid): array {
  $this->ready();
  $this->node($fileId,$uid);
  $tagId=$this->tagId();
  $this->db->beginTransaction();
  try {
   $row=$this->row($fileId);
   if (!$row || $row['status']!=='active' || $row['locker_uid']!==$uid || !$this->isTagged($fileId,$tagId)) {
    throw new RuntimeException('Not the locker, or lock metadata inconsistent');
   }
   // No exemption from the read-only rule: the authorized method only removes the tag.
   $this->tagMap->unassignTags((string)$fileId,'files',[$tagId]);
   $qb=$this->db->getQueryBuilder();
   $qb->update('approvalreadonly_locks')->set('status',$qb->createNamedParameter('released'))
    ->set('released_at',$qb->createNamedParameter(time()))
    ->where($qb->expr()->eq('file_id',$qb->createNamedParameter($fileId)))->executeStatement();
   $this->audit($fileId,$uid,'unlock','success');
   $this->db->commit();
  } catch (\Throwable $e) { $this->db->rollBack(); throw $e; }
  return $this->status($fileId,$uid);
 }
}
