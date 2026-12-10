<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Controllers\ReportController;
use App\Services\HelpService;

/** Help: the user manual in English, Sinhala and Tamil. */
final class HelpController extends Controller
{
    public function index(): void
    {
        $lang = HelpService::lang(get('lang'));
        $chapters = HelpService::chapters();
        $text = HelpService::text($lang);
        $page = (string)get('page');
        if (!isset($chapters[$page])) {
            $page = '';
        }

        // Search index: one entry per section, as plain text in the chosen language.
        $index = [];
        if ($page === '') {
            foreach ($chapters as $cid => $c) {
                foreach ($c['sections'] as $sid => $sec) {
                    $t = self::section($text, $cid, $sid);
                    $body = implode(' ', array_merge([$t['p'] ?? '', $t['read'] ?? ''], $t['steps'] ?? [], $t['tips'] ?? []));
                    $index[] = [
                        'c' => $cid, 's' => $sid,
                        'ct' => $text[$cid]['title'] ?? $cid,
                        't' => strip_tags(HelpService::format((string)($t['t'] ?? $sid), $lang)),
                        'b' => html_entity_decode(strip_tags(HelpService::format($body, $lang)), ENT_QUOTES, 'UTF-8'),
                    ];
                }
            }
        }

        $this->render('help/index', [
            'title' => $text['_ui']['manual'],
            'lang' => $lang,
            'chapters' => $chapters,
            'text' => $text,
            'page' => $page,
            'index' => $index,
            'reports' => ReportController::REPORTS,
        ]);
    }

    /** Text of one section; report sections fall back to the report's own name and description. */
    public static function section(array $text, string $cid, string $sid): array
    {
        $t = $text[$cid]['s'][$sid] ?? [];
        if ($cid === 'reports' && isset(ReportController::REPORTS[$sid])) {
            $t += ['t' => ReportController::REPORTS[$sid][0], 'p' => ReportController::REPORTS[$sid][2]];
        }
        return $t;
    }
}
