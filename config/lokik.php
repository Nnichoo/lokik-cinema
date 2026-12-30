<?php
return [
    // Fill empty studio days for the coming week every night (needs the scheduler).
    'jadwal_otomatis'=>(bool)env('LOKIK_JADWAL_OTOMATIS',true),
];
