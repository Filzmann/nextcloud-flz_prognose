<?php
return ['routes'=>[
 ['name'=>'page#index','url'=>'/','verb'=>'GET'],
 ['name'=>'api#forecast','url'=>'/api/prognose','verb'=>'GET'],
 ['name'=>'demo_admin#install','url'=>'/api/admin/demo-pack/install','verb'=>'POST'],
 ['name'=>'demo_admin#cleanup','url'=>'/api/admin/demo-pack/cleanup','verb'=>'POST'],
]];
