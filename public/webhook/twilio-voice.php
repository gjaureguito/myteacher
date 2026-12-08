<?php
declare(strict_types=1);
// Standalone reject-only endpoint. No database, paid media or outbound API calls.
// Do not configure this endpoint in Twilio until sender eligibility, terms,
// request signature validation and prepaid authorization have been verified.
header('Cache-Control: no-store');
if(($_SERVER['REQUEST_METHOD']??'')!=='POST'){
    header('Allow: POST');
    http_response_code(405);
    exit;
}
header('Content-Type: application/xml; charset=UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?><Response><Reject reason="busy"/></Response>';
