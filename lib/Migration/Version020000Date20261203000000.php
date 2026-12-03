<?php
declare(strict_types=1);
namespace OCA\ApprovalReadOnly\Migration;
use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;
use Doctrine\DBAL\Schema\Table;

final class Version020000Date20261203000000 extends SimpleMigrationStep {
 public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
  /** @var ISchemaWrapper $schema */
  $schema = $schemaClosure();
  if (!$schema->hasTable('approvalreadonly_locks')) {
   $t=$schema->createTable('approvalreadonly_locks');
   $t->addColumn('id','bigint',['autoincrement'=>true,'unsigned'=>true]);
   $t->addColumn('file_id','bigint',['unsigned'=>true]);
   $t->addColumn('locker_uid','string',['length'=>255]);
   $t->addColumn('status','string',['length'=>16]);
   $t->addColumn('reason','text',['notnull'=>false]);
   $t->addColumn('file_etag','string',['length'=>255,'notnull'=>false]);
   $t->addColumn('created_at','bigint');
   $t->addColumn('released_at','bigint',['notnull'=>false]);
   $t->setPrimaryKey(['id']);
   $t->addUniqueIndex(['file_id'],'approvalreadonly_file_unique');
  }
  if (!$schema->hasTable('approvalreadonly_audit')) {
   $t=$schema->createTable('approvalreadonly_audit');
   $t->addColumn('id','bigint',['autoincrement'=>true,'unsigned'=>true]);
   $t->addColumn('file_id','bigint',['unsigned'=>true]);
   $t->addColumn('actor_uid','string',['length'=>255]);
   $t->addColumn('action','string',['length'=>32]);
   $t->addColumn('result','string',['length'=>32]);
   $t->addColumn('reason','text',['notnull'=>false]);
   $t->addColumn('created_at','bigint');
   $t->setPrimaryKey(['id']);
   $t->addIndex(['file_id'],'approvalreadonly_audit_file');
  }
  return $schema;
 }
}
