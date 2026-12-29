<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Services\LeaderboardService;
use App\Services\SessionService;
use Illuminate\Http\Request;

/** The leaderboard for signed-in staff, and the sign-in-free versions for wall screens (paired "display" devices only). */
class LeaderboardController extends Controller
{
    public function __construct(private LeaderboardService $svc) {}

    public function data(Request $r)
    {
        $u = $r->user();
        abort_unless($u->hasPerm('leaderboard.view') && ($u->hasPerm('reports.view') || setting('leaderboard_staff_can_see', true)), 403);

        return $this->ok($this->svc->rank((string) $r->input('period', 'day'), (string) $r->input('metric', 'earned'), $this->svc->showMoneyFor($u)));
    }

    private function display(Request $r): void
    {
        $d = $r->attributes->get('device');
        abort_unless($d && in_array($d->kind, ['display', 'full', 'till'], true), 403, 'This screen is not paired for display.');
    }

    public function displayData(Request $r)
    {
        $this->display($r);

        return $this->ok($this->svc->rank((string) $r->input('period', 'day'), (string) $r->input('metric', 'earned'), $this->svc->showMoneyFor(null)));
    }

    public function displayRooms(Request $r, SessionService $s)
    {
        $this->display($r);

        return $this->ok(['sessions' => $s->live(), 'board' => $s->roomBoard(), 'upcoming' => []]);
    }

    public function displayPage(Request $r, string $what = 'leaderboard')
    {
        $this->display($r);

        return view('display.show', ['what' => $what === 'rooms' ? 'rooms' : 'leaderboard']);
    }
}
