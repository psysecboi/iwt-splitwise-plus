<?php
header('Content-Type: text/html; charset=utf-8');
$xml = @file_get_contents(__DIR__ . '/data/about.xml');
if($xml){
  $doc = new DOMDocument();
  $doc->loadXML($xml);
  $html = '';
  foreach($doc->getElementsByTagName('section') as $section){
    $title = $section->getElementsByTagName('title')[0]->nodeValue ?? '';
    $body = $section->getElementsByTagName('body')[0]->nodeValue ?? '';
    $html .= "<h2>".htmlspecialchars($title)."</h2>\n<p>".nl2br(htmlspecialchars($body))."</p>\n";
  }
} else {
  $html = '<p>About content not available.</p>';
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>About - Splitwise Plus</title>
  <link rel="stylesheet" href="css/style.css" />
</head>
<body class="container">
  <a href="index.html">← Home</a>
  <?php echo $html; ?>
</body>
</html>
