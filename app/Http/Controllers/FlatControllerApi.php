<?php

namespace App\Http\Controllers;

use App\Models\Flat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class FlatControllerApi extends Controller
{
    public function index(Request $request)
    {
        $page = $request->query('page', 0);
        $perpage = $request->query('perpage', 5);

        $flats = Flat::with('house')
            ->skip($page * $perpage)
            ->take($perpage)
            ->get();

        return response()->json($flats);
    }

    public function total()
    {
        return response()->json(['total' => Flat::count()]);
    }

    public function show(string $id)
    {
        return response(Flat::with('house')->find($id));
    }

    public function charges(Request $request, string $id)
{
    $dateFrom = $request->query('date_from');
    $dateTo = $request->query('date_to');

    $query = \App\Models\Charge::with(['period', 'service', 'resource'])
        ->where('id_flat', $id);

    if ($dateFrom) {
        $query->whereHas('period', function ($q) use ($dateFrom) {
            $q->where('date_beg', '>=', $dateFrom);
        });
    }

    if ($dateTo) {
        $query->whereHas('period', function ($q) use ($dateTo) {
            $q->where('date_beg', '<=', $dateTo);
        });
    }

    return response()->json($query->get());
}
    public function store(Request $request)
{
    if (!Gate::allows('create-flat')) {
        return response()->json([
            'code' => 1,
            'message' => 'У вас нет прав на добавление квартиры',
        ]);
    }

    $validated = $request->validate([
        'id_house' => 'required|exists:houses,id',
        'number' => [ 'required', 'integer', 'min:1',
            Rule::unique('flats')->where(function ($query) use ($request) {
            return $query->where('id_house', $request->id_house);
            })],
        'area' => 'required|numeric|min:1',
        'residents' => 'required|integer|min:0',
        'image' => 'required|file|image|max:5120',
        
    ]);

    $file = $request->file('image');
    $fileName = rand(1, 100000) . '_' . $file->getClientOriginalName();

    try {
        $path = Storage::disk('s3')->putFileAs('flat_pictures', $file, $fileName);
        $fileUrl = Storage::disk('s3')->url($path);
    } catch (\Exception $e) {
        return response()->json([
            'code' => 2,
            'message' => 'Ошибка загрузки файла в хранилище S3',
        ]);
    }

    $flat = new Flat($validated);
    $flat->picture_url = $fileUrl;
    $flat->save();

    return response()->json([
        'code' => 0,
        'message' => 'Квартира успешно добавлена',
    ]);
}
}