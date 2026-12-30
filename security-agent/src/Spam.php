<?php
namespace SecurityAgent;

/** Scores submitted forms. Higher means more likely spam. */
final class Spam
{
    const HONEYPOT = 'sa_website_url';
    const TOKEN = 'sa_form_token';
    const DISPOSABLE = '~@(?:mailinator|guerrillamail|10minutemail|tempmail|temp-mail|yopmail|trashmail|sharklasers)\.~i';

    /** Hidden fields for a form: a trap that people never see, and a signed time stamp. */
    public static function fields(string $secret): string
    {
        $t = (string) time();
        $token = $t . '.' . hash_hmac('sha256', $t, $secret);
        return '<div style="position:absolute;left:-9999px" aria-hidden="true">'
            . '<label>Leave empty <input type="text" name="' . self::HONEYPOT . '" tabindex="-1" autocomplete="off"></label></div>'
            . '<input type="hidden" name="' . self::TOKEN . '" value="' . $token . '">';
    }

    /**
     * @param bool $needToken true when the form is known to contain fields()
     * @return array{score:int,reasons:string[]}
     */
    public static function score(array $post, array $c, bool $needToken, ?Db $db = null): array
    {
        $score = 0;
        $why = [];
        $add = static function (int $n, string $reason) use (&$score, &$why) {
            $score += $n;
            $why[] = $reason;
        };

        if (($post[self::HONEYPOT] ?? '') !== '') {
            $add(100, 'honeypot');
        }
        $token = $post[self::TOKEN] ?? '';
        if ($token !== '') {
            $p = explode('.', $token, 2);
            if (count($p) !== 2 || !hash_equals(hash_hmac('sha256', $p[0], $c['secret']), $p[1])) {
                $add(60, 'bad-token');
            } elseif (time() - (int) $p[0] < 2) {
                $add(60, 'too-fast');
            }
        } elseif ($needToken) {
            $add(60, 'no-token');
        }

        unset($post[self::HONEYPOT], $post[self::TOKEN]);
        foreach ($c['exclude_fields'] as $f) {
            unset($post[$f]);
        }
        $text = implode("\n", $post);
        $links = preg_match_all('~https?://|\bwww\.~i', $text);
        if ($links > 2) {
            $add(min(60, 15 * ($links - 1)), "links:$links");
        }
        if (preg_match('~\[(?:url|link)[=\]]~i', $text)) {
            $add(40, 'bbcode-link');
        }
        if (preg_match('~<a\s[^>]*href~i', $text)) {
            $add(30, 'html-link');
        }
        foreach ($c['spam_words'] as $word) {
            if (preg_match('~(?<![\pL\pN])' . preg_quote($word, '~') . '(?![\pL\pN])~iu', $text)) {
                $add(30, "word:$word");
            }
        }
        if (preg_match(self::DISPOSABLE, $text)) {
            $add(20, 'disposable-email');
        }
        // The same linked message arriving again and again, from any address.
        if ($db && $links > 0 && strlen($text) > 40 && $db->hit('message', sha1(strtolower($text)), 3600) > 3) {
            $add(60, 'repeated-message');
        }
        return ['score' => $score, 'reasons' => $why];
    }
}
