<?php

namespace App\Http\Controllers;

use App\Helper\Helper;
use App\Models\Camp;
use App\Models\HealthInformation;
use App\Models\Help;
use App\Models\Intervention;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Intervention\Image\Facades\Image;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Yajra\DataTables\Facades\DataTables;

class InterventionController extends Controller
{
    /**
     * Felder, die das Interventionsformular setzen darf. Zuordnung (health_information_id, intervention_master_id)
     * Nummern (serial_number, max_serial_number) und Bildpfade (file, nur aus Uploads) bestimmt der Server.
     */
    private const FORM_FIELDS = [
        'date', 'time', 'parameter', 'value', 'medication', 'comment', 'user_erf', 'health_status_id',
        'further_treatment', 'user_close', 'date_close', 'time_close', 'comment_close',
    ];

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        //
        $healthinformation = [];
        $title = 'Interventionen';
        $help = Help::where('title', $title)->first();

        return view('dashboard.interventions.index', compact('healthinformation', 'title', 'help'));
    }

    public function createDataTables(Request $request)
    {
        //
        $camp = Auth::user()->camp;
        $input = $request->all();
        $filter = $request->input('filter') === 'master';
        $healthinfo = HealthInformation::where('id', '=', $request->input('info'))->first();
        $interventions = $camp->interventions()
            ->when($filter, function ($query) {
                $query->whereNull('intervention_master_id');
            })
            ->when($healthinfo, function ($query, $healthinfo) {
                $query->where('health_information_id', '=', $healthinfo['id']);
            })
            ->get();

        return DataTables::of($interventions)
            ->addColumn('number', function (Intervention $intervention) {
                return $intervention->number();
            })
            ->addColumn('code', function (Intervention $intervention) {
                $healthinfo = $intervention->health_information;
                $code = $healthinfo['code'].Helper::getName($healthinfo);

                return '<a href='.\URL::route('healthinformation.show', $healthinfo).'>'.$code.'</a>';
            })
            ->addColumn('user', function (Intervention $intervention) {
                return $intervention->user['name'];
            })
            ->addColumn('status', function (Intervention $intervention) {
                $status = Helper::getHealthStatus($intervention);

                return $status ?? 'Abgeschlossen';
            })
            ->addColumn('abschluss', function (Intervention $intervention) {
                if (isset($intervention['date_close'])) {
                    $status = Carbon::parse($intervention['date_close'])->format('d.m.Y').' '.$intervention['time_close'].' - '.$intervention['user_close'].'<br>';
                    $status .= $intervention['further_treatment'].'<br>';
                    $status .= $intervention['comment_close'];
                } else {
                    $status = 'Offen';
                }

                return $status;
            })
            ->addColumn('picture', function (Intervention $intervention) {
                if ($intervention['file']) {
                    return '<a href="#" class="intervention_image"><img src="'.e($intervention->imageUrl()).'" alt="" width="250px"></a>';
                } else {
                    return '';
                }
            })
            ->editColumn('date', function (Intervention $intervention) {
                return Carbon::parse($intervention['date'])->format('d.m.Y').'<br>'.$intervention['time'];
            })
            ->addColumn('intervention', function (Intervention $intervention) use ($filter) {
                $text = '1. '.$intervention['parameter'].'<br>';
                $text .= '2. '.$intervention['value'];
                $text .= isset($intervention['medication']) ? '<br>3. '.$intervention['medication'] : '';
                if ($filter) {
                    foreach ($intervention->interventions as $intervention_slave) {
                        $text .= '<br><div class="mt-2 text-bold">Nr. '.$intervention_slave->number().'</div>';
                        $text .= '1. '.$intervention_slave['parameter'].'<br>';
                        $text .= '2. '.$intervention_slave['value'];
                        $text .= isset($intervention_slave['medication']) ? '<br>3. '.$intervention_slave['medication'] : '';
                    }
                }

                return $text;
            })
            ->addColumn('actions', function (Intervention $intervention) {
                $actions = '<a href='.\URL::route('interventions.edit', $intervention).' title="Intervention Bearbeiten"><i class="fa-regular fa-pen-to-square fa-xl"></i></a>';

                return $actions;
            })
            ->rawColumns(['code', 'picture', 'intervention', 'status', 'abschluss', 'actions', 'date'])
            ->make(true);

    }

    public function close(Intervention $intervention)
    {
        $this->authorizeCamp($intervention->health_information?->camp_id);
        if (! isset($intervention['date_close'])) {
            $intervention['date_close'] = Carbon::now()->toDateString();
            $intervention['time_close'] = Carbon::now()->toTimeString();
            $intervention['to_close'] = true;
        }

        return Helper::getHealthInformationShow($intervention, null, true);
    }

    public function createNew(HealthInformation $healthInformation, Intervention $intervention)
    {
        $this->authorizeCamp($healthInformation->camp_id);
        $this->authorizeCamp($intervention->health_information?->camp_id);
        $intervention = new Intervention([
            'intervention_master_id' => $intervention['id'],
            'health_information_id' => $healthInformation['id'],
            'date' => Carbon::now()->toDateString(),
            'time' => Carbon::now()->toTimeString(),
        ]);

        return Helper::getHealthInformationShow($intervention, $healthInformation);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return RedirectResponse
     */
    public function store(Request $request)
    {
        //
        $input = Arr::only($request->all(), [...self::FORM_FIELDS, 'health_information_id', 'intervention_id', 'intervention_master_id']);
        $user = Auth::user();
        $input['user_id'] = $user['id'];
        $health_information = HealthInformation::findOrFail($input['health_information_id']);
        $this->authorizeCamp($health_information->camp_id);
        $this->authorizeInterventionIds($request, $health_information);
        $camp = Camp::where('id', $health_information['camp_id'])->first();
        if (! $camp['demo'] && $file = $request->file('file')) {
            $input['file'] = $this->storeImage($file, $camp, $health_information);
        }

        if (isset($input['intervention_id'])) {
            $intervention = Intervention::findOrFail($input['intervention_id']);
            $intervention->update($input);
            if (isset($intervention['date_close'])) {
                foreach ($intervention->interventions as $intervention_slave) {
                    if (! isset($intervention_slave['date_close'])) {
                        $intervention_slave->update([
                            'date_close' => $intervention['date_close'],
                            'time_close' => $intervention['time_close'],
                            'comment_close' => $intervention['comment_close'],
                            'further_treatment' => $intervention['further_treatment'],
                            'user_close' => $intervention['user_close'],
                            'health_information_id' => $health_information['id'],
                        ]);
                    }
                }
            }
        } else {
            if (isset($input['intervention_master_id'])) {
                $intervention_master = Intervention::findOrFail($input['intervention_master_id']);
                $input['serial_number'] = $intervention_master['max_serial_number'] + 1;
                $intervention = Intervention::create($input);
                $intervention_master->update(['max_serial_number' => $input['serial_number']]);
            } else {
                $input['serial_number'] = $camp['max_serial_number'] + 1;
                $intervention = Intervention::create($input);
                $camp->update(['max_serial_number' => $input['serial_number']]);
            }
        }

        if (isset($intervention['intervention_master_id'])) {
            $intervention_master = Intervention::findOrFail($intervention['intervention_master_id']);
        } else {
            $intervention_master = $intervention;
        }
        Helper::UpdateInterventionStatus($intervention_master);

        return to_route('healthinformation.show', $health_information);

    }

    /**
     * Display the specified resource.
     *
     * @param  HealthInformation  $healthInformation
     * @return Response
     */
    public function show(HealthInformation $healthinformation)
    {
        //

    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  HealthInformation  $healthInformation
     * @return Response
     */
    public function edit(Intervention $intervention)
    {
        $this->authorizeCamp($intervention->health_information?->camp_id);

        return Helper::getHealthInformationShow($intervention);

    }

    /**
     * Update the specified resource in storage.
     *
     * @return Response
     */
    public function update(Request $request, HealthInformation $healthInformation)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @return Response
     */
    public function destroy(HealthInformation $healthInformation)
    {
        //
    }

    /**
     * Bild einer Intervention ausliefern, nur für Benutzer des Lagers.
     */
    public function image(Intervention $intervention): BinaryFileResponse
    {
        $this->authorizeCamp($intervention->health_information?->camp_id);

        $path = Helper::uploadedFilePath($intervention['file']);
        abort_if($path === null, 404);

        return response()->file($path);
    }

    /**
     * Speichert ein Bild im privaten Upload-Ordner (storage/app/files) und gibt den Pfad relativ zu storage/ zurück.
     */
    private function storeImage(UploadedFile $file, Camp $camp, HealthInformation $healthInformation): string
    {
        $savePath = 'app/files/'.$camp['code'].'/'.$healthInformation['code'];
        $directory = storage_path($savePath);
        if (! File::isDirectory($directory)) {
            File::makeDirectory($directory, 0775, true);
        }
        $name = Str::uuid().'_'.str_replace(' ', '', $file->getClientOriginalName());
        Image::make($file)->save($directory.'/'.$name, 80);

        return $savePath.'/'.$name;
    }

    /**
     * Alle Interventionen, die store() per ID aus dem Request lädt, müssen zum selben Gesundheitsblatt gehören.
     */
    private function authorizeInterventionIds(Request $request, HealthInformation $healthInformation): void
    {
        $ids = array_filter([
            $request->input('intervention_id'),
            $request->input('intervention_master_id'),
        ]);

        foreach ($ids as $id) {
            $intervention = Intervention::findOrFail($id);
            abort_unless($intervention->health_information_id === $healthInformation->id, 403);
        }
    }
}
