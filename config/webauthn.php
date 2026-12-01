<?php
return [
 'rp_name'=>'ADMS Attendance System',
 'rp_id'=>getenv('WEBAUTHN_RP_ID') ?: 'localhost',
 'origin'=>getenv('WEBAUTHN_ORIGIN') ?: 'http://localhost:8000',
 'ttl'=>120,
];
