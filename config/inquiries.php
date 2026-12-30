<?php
return [
 'enabled'=>(bool) env('CONTACT_FORM_ENABLED',false),
 'notifications_enabled'=>(bool) env('INQUIRY_NOTIFICATIONS_ENABLED',false),
 'recipient'=>env('INQUIRY_RECIPIENT'),
];
