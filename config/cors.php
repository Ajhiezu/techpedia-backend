<?php
// Both supported frontends use same-origin API access; no cross-origin access is required.
return [
 'paths'=>['api/*'],
 'allowed_methods'=>['GET','POST','PUT','PATCH','DELETE','OPTIONS'],
 'allowed_origins'=>[],
 'allowed_origins_patterns'=>[],
 'allowed_headers'=>['Accept','Content-Type','X-CSRF-TOKEN','X-Requested-With','Idempotency-Key'],
 'exposed_headers'=>[],
 'max_age'=>0,
 'supports_credentials'=>false,
];
