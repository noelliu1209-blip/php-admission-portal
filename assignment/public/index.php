<?php
require dirname(__DIR__).'/src/common.php';
try {
    $db=database();
    $cfg=limits($db,$db->query('SELECT mode FROM operations WHERE id=1')->fetchColumn());
} catch (Throwable) {
    http_response_code(503);
    header('Retry-After: 30');
    exit('Service temporarily unavailable. Please try again later.');
}
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$ref = $_GET['ref'] ?? '';
$receipt = is_string($ref) && isset($_SESSION['owned'][$ref]);
?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admissions · Linden Institute</title>
<link rel="stylesheet" href="/style.css">
<script defer src="/js/jquery.min.js"></script><script defer src="/js/form.js"></script>
</head><body>
<header><strong><span aria-hidden="true">✳</span> Linden Institute</strong><small>Admissions &nbsp; / &nbsp; Trial</small></header>
<main>
<aside>
<b>UNDERGRADUATE ADMISSIONS</b>
<h1><?= $receipt?'Application received':'Apply to Linden' ?></h1>
<p><?= $receipt?'Keep this page open to review your files. Only this browser session can access them.':'Tell us about yourself and share two supporting files. All fields are required.' ?></p>
<div class="art" aria-hidden="true"></div>
</aside>
<?php if ($receipt): $safe=htmlspecialchars($ref,ENT_QUOTES,'UTF-8'); ?>
<section>
<b>APPLICATION REFERENCE</b><p class="ref"><?= $safe ?></p>
<?php
try { $state=jobState($db,$ref); } catch (Throwable) { $state='unavailable'; }
if ($state!=='ready'): ?>
<h2>Preview on hold</h2>
<p>Status: <?= htmlspecialchars($state) ?>. Files stay private until checks pass.</p>
<p><?= $state==='failed'?'Contact the operator.':'Refresh this page later to check progress.' ?></p>
<?php else: ?>
<h2>Review your files</h2>
<a href="/preview.php?ref=<?= $safe ?>&amp;type=pdf" target="_blank" rel="noopener">Open PDF in a new tab ↗</a>
<iframe title="Uploaded PDF" src="/preview.php?ref=<?= $safe ?>&amp;type=pdf"></iframe>
<video controls preload="metadata" src="/preview.php?ref=<?= $safe ?>&amp;type=video"></video>
<?php endif ?>
<a href="/">Start another application →</a>
</section>
<?php else: ?>
<form method="post" action="/submit.php" enctype="multipart/form-data">
<input type="hidden" name="request" value="<?= bin2hex(random_bytes(16)) ?>">
<input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
<h2><em>01</em> Personal details</h2>
<label>Full name<input name="name" maxlength="100" required autocomplete="off"></label>
<div class="pair">
<label>Email address<input type="email" name="email" maxlength="254" required></label>
<label>Phone number<input type="tel" name="phone" maxlength="24" required></label>
</div>
<label>Programme<select name="programme" required><option value="">Select a programme</option><option>Computing</option><option>Design</option><option>Business</option></select></label>
<label>Personal statement<textarea name="statement" rows="4" maxlength="1500" required placeholder="What interests you about this programme?"></textarea></label>
<h2><em>02</em> Supporting files</h2>
<label>Application document <small>PDF · up to <?= $cfg['max_pdf_mb'] ?> MiB</small><input type="file" name="pdf" data-limit="<?= $cfg['max_pdf_mb'] ?>" accept=".pdf" required></label>
<label>Introduction video <small>MP4 or WebM · up to <?= $cfg['max_video_mb'] ?> MiB</small><input type="file" name="video" data-limit="<?= $cfg['max_video_mb'] ?>" accept=".mp4,.webm" required></label>
<label class="agree"><input type="checkbox" name="agree" value="yes" required>I am using fictional details and sample files only. This trial stores submissions until the operator resets it.</label>
<progress hidden max="100" aria-label="Upload progress"></progress>
<div role="alert"></div>
<button>Submit application &nbsp; →</button>
</form>
<?php endif ?>
</main></body></html>
