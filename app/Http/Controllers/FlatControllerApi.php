<?php

namespace App\Http\Controllers;

use App\Models\Flat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class FlatControllerApi extends Controller
{
    public function index(Request $request)
    {
        $page = $request->query('page', 0);
        $perpage = $request->query('perpage', 5);
        $search = $request->query('search', '');

        $flats = Flat::with('house')
            ->where('number', 'LIKE', '%' . $search . '%')
            ->skip($page * $perpage)
            ->take($perpage)
            ->get();

        return response()->json($flats);
    }

    public function total(Request $request)
{
        $search = $request->query('search', '');

        return response()->json([
            'total' => Flat::where('number', 'LIKE', '%' . $search . '%')->count(),
        ]);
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
    public function destroy(string $id)
    {
        if (!Gate::allows('delete-flat')) {
            return response()->json([
                'code' => 1,
                'message' => 'У вас нет прав на удаление квартиры',
            ], 401);
        }

        $flat = Flat::find($id);
        if (!$flat) {
            return response()->json(['code' => 1, 'error' => 'Квартира не найдена']);
        }

        if (\App\Models\Charge::where('id_flat', $id)->count()
            || \App\Models\Payment::where('id_flat', $id)->count()) {
            return response()->json(['code' => 1, 'error' => 'Нельзя удалить квартиру с начислениями или платежами']);
        }

        $deleted = Flat::destroy($id);
        if ($deleted === 0) {
            return response()->json(['code' => 1, 'error' => 'Квартира не найдена']);
        }

        return response()->json(['code' => 0, 'message' => 'Квартира успешно удалена']);
    }

    public function update(Request $request, string $id)
    {
        if (!Gate::allows('update-flat')) {
            return response()->json([
                'code' => 1,
                'message' => 'У вас нет прав на редактирование квартиры',
            ]);
        }

        $validated = $request->validate([
            'id_house' => 'required|exists:houses,id',
            'number' => 'required|integer|min:1',
            'area' => 'required|numeric|min:1',
            'residents' => 'required|integer|min:0',
            'image' => 'nullable|file|image|max:5120',
        ]);

        try {
            $flat = Flat::findOrFail($id);
            $flat->id_house = $validated['id_house'];
            $flat->number = $validated['number'];
            $flat->area = $validated['area'];
            $flat->residents = $validated['residents'];

            if ($request->hasFile('image')) {
                try {
                    // сырое значение из БД: аксессор отдаёт presigned-URL, он не годится для поиска ключа
                    $raw = $flat->getRawOriginal('picture_url');
                    if ($raw) {
                        $path = parse_url($raw, PHP_URL_PATH);
                        $oldKey = Str::after($path, config('filesystems.disks.s3.bucket') . '/');
                        if ($oldKey === $path) {
                            $oldKey = ltrim($path, '/');
                        }
                        if (Storage::disk('s3')->exists($oldKey)) {
                            Storage::disk('s3')->delete($oldKey);
                        }
                    }
                    $file = $request->file('image');
                    $fileName = rand(1, 100000) . '_' . $file->getClientOriginalName();
                    $newPath = Storage::disk('s3')->putFileAs('flat_pictures', $file, $fileName);
                    $flat->picture_url = Storage::disk('s3')->url($newPath);
                } catch (\Exception $e) {
                    return response()->json([
                        'message' => 'Error uploading file to S3: ',
                        'error' => ['code' => $e->getCode(), 'message' => $e->getMessage()],
                    ], 500);
                }
            }

            $flat->save();
            return response()->json([
                'code' => 0,
                'message' => 'Квартира успешно обновлена',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'code' => 2,
                'message' => 'Ошибка при обновлении: ' . $e->getMessage(),
            ], 500);
        }
    }
}