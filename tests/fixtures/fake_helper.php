<?php
// Stand-in for magika_helper.py in the unit tests: same input and output
// format, run with the PHP binary instead of Python, so CI needs no Magika.
$paths = json_decode(stream_get_contents(STDIN), true);
if (!is_array($paths)) { fwrite(STDERR, "bad input\n"); exit(2); }
$types = [
    "\x89PNG" => ['png', 'image/png', 'PNG image data', 'image', ['png'], false, 0.99],
    '%PDF'    => ['pdf', 'application/pdf', 'PDF document', 'document', ['pdf'], false, 0.98],
    'id,'     => ['csv', 'text/csv', 'CSV document', 'code', ['csv'], true, 0.95],
    'MZ'      => ['pebin', 'application/x-dosexec', 'PE Windows executable', 'executable', ['exe', 'dll'], false, 0.97],
    'hello'   => ['txt', 'text/plain', 'Generic text document', 'text', ['txt'], true, 0.80],
];
$results = [];
foreach ($paths as $p) {
    if (!is_file($p)) { $results[$p] = ['error' => 'file_not_found_error']; continue; }
    $head = (string) file_get_contents($p, false, null, 0, 16);
    $r = ['unknown', 'application/octet-stream', 'Unknown binary data', 'unknown', [], false, 0.5];
    foreach ($types as $prefix => $t) { if (str_starts_with($head, $prefix)) { $r = $t; break; } }
    $results[$p] = array_combine(['label', 'mime_type', 'description', 'group', 'extensions', 'is_text', 'score'], $r);
}
echo json_encode(['magika_version' => 'fake', 'model' => 'fake_model', 'results' => $results]);
