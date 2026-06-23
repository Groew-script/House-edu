<?php
$lines = file('C:/Users/vc/.gemini/antigravity/brain/e91864f3-4871-4374-ba30-b1da6c5fedb2/.system_generated/logs/transcript.jsonl');
foreach ($lines as $line) {
    $data = json_decode($line, true);
    if (isset($data['type']) && $data['type'] === 'VIEW_FILE_RESPONSE' && strpos($data['content'] ?? '', 'meuCanal.css') !== false && strpos($data['content'] ?? '', 'The following code has been modified') !== false) {
        $content = $data['content'];
        $lines_content = explode("\n", $content);
        $found = false;
        $out = [];
        foreach ($lines_content as $l) {
            if (strpos($l, 'The following code has been modified') === 0) {
                $found = true;
                continue;
            }
            if (strpos($l, 'The above content shows') === 0) {
                $found = false;
                break;
            }
            if ($found && preg_match('/^\d+:\s(.*)$/', $l, $m)) {
                $out[] = rtrim($m[1], "\r");
            }
        }
        file_put_contents('c:/xampp/htdocs/eco/meuCanal/meuCanal_original.css', implode("\n", $out));
        echo "Successfully recovered original CSS.";
        break;
    }
}
