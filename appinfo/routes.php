<?php
declare(strict_types=1);
return [
 'routes' => [['name'=>'page#index','url'=>'/','verb'=>'GET']],
 'ocs' => [
  ['name'=>'freeze#browse','url'=>'/api/v1/browser','verb'=>'GET'],
  ['name'=>'freeze#status','url'=>'/api/v1/files/{fileId}','verb'=>'GET'],
  ['name'=>'freeze#history','url'=>'/api/v1/files/{fileId}/history','verb'=>'GET'],
  ['name'=>'freeze#lock','url'=>'/api/v1/files/{fileId}/lock','verb'=>'POST'],
  ['name'=>'freeze#unlock','url'=>'/api/v1/files/{fileId}/unlock','verb'=>'POST'],
 ],
];
