<?php

namespace App\Http\Controllers;

use App\Models\HealthForm;
use App\Models\HealthInformation;
use App\Models\Help;
use App\Models\Intervention;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use OwenIt\Auditing\Models\Audit;

class AuditController extends Controller
{
    /**
     * Filterwert => [Model-Klasse, Anzeigename].
     *
     * @var array<string, array{class-string, string}>
     */
    public const TYPES = [
        'health_form' => [HealthForm::class, 'Gesundheitsblatt'],
        'health_information' => [HealthInformation::class, 'Patientenakte'],
        'intervention' => [Intervention::class, 'Intervention'],
    ];

    /**
     * Event => Anzeigename.
     *
     * @var array<string, string>
     */
    public const EVENTS = [
        'created' => 'Erstellt',
        'updated' => 'Geändert',
        'deleted' => 'Gelöscht',
        'restored' => 'Wiederhergestellt',
    ];

    public const PER_PAGE = 50;

    /**
     * Änderungen an Datensätzen des aktuellen Lagers, neueste zuerst, filterbar nach Art, Aktion und Suchtext.
     * Die Gesundheitsdaten liegen in einer eigenen Datenbank, darum ID-Listen statt Unterabfragen.
     */
    public function index(Request $request): View
    {
        $camp = Auth::user()->camp;
        $type = array_key_exists($request->query('type'), self::TYPES) ? $request->query('type') : 'all';
        $event = array_key_exists($request->query('event'), self::EVENTS) ? $request->query('event') : 'all';
        $search = trim((string) $request->query('q', ''));

        $healthInformationIds = HealthInformation::where('camp_id', $camp->id)->pluck('id');
        $campRecords = [
            'health_form' => HealthForm::where('camp_id', $camp->id)->pluck('id'),
            'health_information' => $healthInformationIds,
            'intervention' => Intervention::whereIn('health_information_id', $healthInformationIds)->pluck('id'),
        ];
        if ($type !== 'all') {
            $campRecords = [$type => $campRecords[$type]];
        }

        $audits = Audit::with('user')
            ->where(function (Builder $query) use ($campRecords) {
                foreach ($campRecords as $key => $ids) {
                    $query->orWhere(fn (Builder $records) => $records
                        ->where('auditable_type', self::TYPES[$key][0])
                        ->whereIn('auditable_id', $ids));
                }
            })
            ->when($event !== 'all', fn (Builder $query) => $query->where('event', $event))
            ->when($search !== '', function (Builder $query) use ($search) {
                $like = '%'.$search.'%';
                $query->where(fn (Builder $text) => $text
                    ->where('old_values', 'like', $like)
                    ->orWhere('new_values', 'like', $like)
                    ->orWhereHasMorph('user', [User::class], fn (Builder $user) => $user->where('username', 'like', $like)));
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $title = 'Audit-Trail';
        $help = Help::where('title', $title)->first();
        $typeLabels = array_map(fn (array $typeInfo) => $typeInfo[1], self::TYPES);
        $classLabels = array_column(self::TYPES, 1, 0);

        return view('dashboard.audits', compact('audits', 'title', 'help', 'type', 'event', 'search', 'typeLabels', 'classLabels') + [
            'eventLabels' => self::EVENTS,
        ]);
    }
}
