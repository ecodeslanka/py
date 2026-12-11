<?php
declare(strict_types=1);

final class HelpController extends Controller
{
    public function index(): void
    {
        $videos = DB::all('SELECT * FROM training_videos WHERE status = "active" ORDER BY sort_order, id');
        foreach ($videos as &$v) {
            $v['embed'] = self::embed($v['video_url']);
        }
        unset($v);
        $this->render('dashboard/help', ['title' => 'Training Videos', 'videos' => $videos]);
    }

    public static function embed(string $url): ?string
    {
        if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/' . $m[1];
        }
        if (preg_match('~vimeo\.com/(\d+)~', $url, $m)) {
            return 'https://player.vimeo.com/video/' . $m[1];
        }
        return null;
    }
}
