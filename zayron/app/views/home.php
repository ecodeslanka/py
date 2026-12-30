<?php
use Zayron\App;
use function Zayron\{h, L};
$features = [
    [L('Stops attacks', 'ප්‍රහාර නවත්වයි'), L('SQL injection, script injection, dangerous uploads and password guessing are blocked before they reach your site.', 'SQL injection, script ප්‍රහාර, භයානක uploads සහ මුරපද අනුමාන කිරීම් ඔබේ site එකට ළඟා වීමට පෙර නවත්වයි.')],
    [L('AI site check', 'AI site පරීක්ෂාව'), L('Checks your site from outside and explains what to fix first, in simple words.', 'ඔබේ site එක පිටතින් පරීක්ෂා කර මුලින්ම හැදිය යුතු දේ සරලව කියා දෙයි.')],
    [L('AI attack analysis', 'AI ප්‍රහාර විශ්ලේෂණය'), L('Finds which events belong to the same attacker and suggests what to block.', 'එකම ප්‍රහාරකයාගේ සිදුවීම් හඳුනාගෙන අවහිර කළ යුතු දේ යෝජනා කරයි.')],
    [L('Robot check', 'Robot පරීක්ෂාව'), L('No picture puzzles. One press, and the browser proves itself.', 'පින්තූර තේරීම් නැත. එක ඔබීමකින් browser එක තහවුරු වේ.')],
    [L('Spam and bots', 'ස්පෑම් සහ robots'), L('Stops form spam, fake search engines and unwanted AI crawlers.', 'Form spam, ව්‍යාජ search engines සහ අනවශ්‍ය AI crawlers නවත්වයි.')],
    [L('Virus and file scan', 'වයිරස් සහ ගොනු පරීක්ෂාව'), L('Finds web shells and shows which files were added or changed.', 'Web shells සොයා, එකතු වූ හෝ වෙනස් වූ ගොනු පෙන්වයි.')],
];
$steps = [[L('Register', 'ලියාපදිංචි වන්න'), L('Make a free account.', 'නොමිලේ ගිණුමක් සාදන්න.')], [L('Add and verify', 'එකතු කර තහවුරු කරන්න'), L('Prove the website is yours with a meta tag, file or DNS record.', 'Meta tag, ගොනුවක් හෝ DNS record එකකින් site එක ඔබේ බව තහවුරු කරන්න.')], [L('Protect', 'ආරක්ෂා කරන්න'), L('Upload one folder and add one line of code.', 'එක folder එකක් upload කර එක code පේළියක් එකතු කරන්න.')]];
?>
<section class="hero">
  <div><h1><?= h(L('Your website, guarded day and night', 'ඔබේ වෙබ් අඩවියට දිවා රෑ මුරකරුවෙක්')) ?></h1>
  <p><?= h(L('ZAYRON blocks attacks, spam and harmful robots, and uses AI to tell you what is happening and what to fix.', 'ZAYRON ප්‍රහාර, ස්පෑම් සහ හානිකර robots නවත්වා, සිදුවන දේ සහ හැදිය යුතු දේ AI මගින් සරලව කියා දෙයි.')) ?></p>
  <p><?php if (App::$c['allow_registration']): ?><a class="btn big" href="index.php?p=register"><?= h(L('Protect my website', 'මගේ site එක ආරක්ෂා කරන්න')) ?></a><?php endif ?> <a href="index.php?p=login"><?= h(L('Log in', 'ඇතුල් වන්න')) ?></a></p></div>
  <img src="assets/logo.png" alt="" width="640" height="534">
</section>
<section><h2><?= h(L('What it does', 'කරන දේ')) ?></h2><div class="features"><?php foreach ($features as $x): ?><div><h3><?= h($x[0]) ?></h3><p><?= h($x[1]) ?></p></div><?php endforeach ?></div></section>
<section><h2><?= h(L('How to start', 'පටන් ගන්නා හැටි')) ?></h2><ol class="steps"><?php foreach ($steps as $x): ?><li><h3><?= h($x[0]) ?></h3><p><?= h($x[1]) ?></p></li><?php endforeach ?></ol></section>
